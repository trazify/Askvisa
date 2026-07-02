import os
import sys
import json
import time
from pathlib import Path

# Add the local graphify directory to sys.path so we import the exact code in the workspace
# (rather than the installed package, though they are likely similar)
sys.path.insert(0, str(Path('.').resolve()))

from graphify.extract import collect_files, extract
from graphify.cache import check_semantic_cache, save_semantic_cache
from graphify.llm import extract_corpus_parallel
from graphify.build import build_from_json
from graphify.cluster import cluster, score_all
from graphify.analyze import god_nodes, surprising_connections, suggest_questions
from graphify.report import generate
from graphify.export import to_json

def main():
    print("--- Starting Extraction Script ---")
    
    # Load detection results
    detect_path = Path('graphify-out/.graphify_detect.json')
    if not detect_path.exists():
        print("Error: detect file not found. Run detection first.")
        sys.exit(1)
        
    detect = json.loads(detect_path.read_text(encoding='utf-8-sig'))
    files = detect.get('files', {})
    
    # --- Part A: AST Extraction ---
    print("\n--- Part A: AST Extraction ---")
    code_files = []
    for f in files.get('code', []):
        code_files.extend(collect_files(Path(f)) if Path(f).is_dir() else [Path(f)])
        
    if code_files:
        print(f"Running AST extraction on {len(code_files)} code files...")
        ast_result = extract(code_files, cache_root=Path('.'))
        Path('graphify-out/.graphify_ast.json').write_text(json.dumps(ast_result, indent=2), encoding='utf-8')
        print(f"AST: {len(ast_result['nodes'])} nodes, {len(ast_result['edges'])} edges")
    else:
        ast_result = {'nodes': [], 'edges': [], 'input_tokens': 0, 'output_tokens': 0}
        Path('graphify-out/.graphify_ast.json').write_text(json.dumps(ast_result, indent=2), encoding='utf-8')
        print("No code files - skipped AST extraction")
        
    # --- Part B: Semantic Extraction ---
    print("\n--- Part B: Semantic Extraction ---")
    doc_files = [Path(f) for f in files.get('document', [])]
    paper_files = [Path(f) for f in files.get('paper', [])]
    image_files = [Path(f) for f in files.get('image', [])]
    semantic_files = doc_files + paper_files + image_files
    
    cached_nodes = []
    cached_edges = []
    cached_hyperedges = []
    fresh_nodes = []
    fresh_edges = []
    fresh_hyperedges = []
    total_in = 0
    total_out = 0
    
    if semantic_files:
        print(f"Checking cache for {len(semantic_files)} semantic files...")
        sem_paths_str = [str(p) for p in semantic_files]
        cached_nodes, cached_edges, cached_hyperedges, uncached = check_semantic_cache(sem_paths_str, root=Path('.'))
        
        # Save cached results for merging later
        cache_count = len(semantic_files) - len(uncached)
        print(f"Cache: {cache_count} files hit, {len(uncached)} files need extraction")
        
        if uncached:
            print(f"Running semantic extraction on {len(uncached)} files via Gemini...")
            # Run extract_corpus_parallel using gemini backend
            fresh = extract_corpus_parallel(
                [Path(p) for p in uncached],
                backend="gemini",
                root=Path('.')
            )
            fresh_nodes = fresh.get("nodes", [])
            fresh_edges = fresh.get("edges", [])
            fresh_hyperedges = fresh.get("hyperedges", [])
            total_in = fresh.get("input_tokens", 0)
            total_out = fresh.get("output_tokens", 0)
            
            print(f"Semantic extraction finished: {len(fresh_nodes)} nodes, {len(fresh_edges)} edges")
            print(f"Tokens used: {total_in:,} input / {total_out:,} output")
            
            # Save fresh to cache
            saved = save_semantic_cache(fresh_nodes, fresh_edges, fresh_hyperedges, root=Path('.'))
            print(f"Cached {saved} files")
            
            # Save fresh to semantic_new
            Path('graphify-out/.graphify_semantic_new.json').write_text(json.dumps({
                'nodes': fresh_nodes, 'edges': fresh_edges, 'hyperedges': fresh_hyperedges,
                'input_tokens': total_in, 'output_tokens': total_out
            }, indent=2), encoding='utf-8')
    else:
        print("No semantic files found - skipping semantic extraction")
        
    # Merge cached + fresh semantic results
    all_sem_nodes = cached_nodes + fresh_nodes
    all_sem_edges = cached_edges + fresh_edges
    all_sem_hyperedges = cached_hyperedges + fresh_hyperedges
    
    # Deduplicate semantic nodes by ID
    seen_sem = set()
    deduped_sem_nodes = []
    for n in all_sem_nodes:
        if n['id'] not in seen_sem:
            seen_sem.add(n['id'])
            deduped_sem_nodes.append(n)
            
    semantic_result = {
        'nodes': deduped_sem_nodes,
        'edges': all_sem_edges,
        'hyperedges': all_sem_hyperedges,
        'input_tokens': total_in,
        'output_tokens': total_out
    }
    Path('graphify-out/.graphify_semantic.json').write_text(json.dumps(semantic_result, indent=2), encoding='utf-8')
    print(f"Semantic merge complete: {len(deduped_sem_nodes)} nodes, {len(all_sem_edges)} edges")
    
    # --- Part C: Merge AST + Semantic ---
    print("\n--- Part C: Merge AST + Semantic ---")
    seen_nodes = {n['id'] for n in ast_result['nodes']}
    merged_nodes = list(ast_result['nodes'])
    for n in semantic_result['nodes']:
        if n['id'] not in seen_nodes:
            merged_nodes.append(n)
            seen_nodes.add(n['id'])
            
    merged_edges = ast_result['edges'] + semantic_result['edges']
    merged_hyperedges = semantic_result.get('hyperedges', [])
    
    merged_result = {
        'nodes': merged_nodes,
        'edges': merged_edges,
        'hyperedges': merged_hyperedges,
        'input_tokens': semantic_result.get('input_tokens', 0),
        'output_tokens': semantic_result.get('output_tokens', 0)
    }
    Path('graphify-out/.graphify_extract.json').write_text(json.dumps(merged_result, indent=2), encoding='utf-8')
    print(f"Final extraction merge: {len(merged_nodes)} nodes, {len(merged_edges)} edges ({len(ast_result['nodes'])} AST + {len(semantic_result['nodes'])} semantic)")

    # --- Step 4: Build Graph, Cluster, Analyze, Report ---
    print("\n--- Step 4: Building Graph & Clustering ---")
    G = build_from_json(merged_result)
    communities = cluster(G)
    cohesion = score_all(G, communities)
    
    tokens = {'input': merged_result.get('input_tokens', 0), 'output': merged_result.get('output_tokens', 0)}
    gods = god_nodes(G)
    surprises = surprising_connections(G, communities)
    labels = {cid: 'Community ' + str(cid) for cid in communities}
    questions = suggest_questions(G, communities, labels)
    
    report = generate(G, communities, cohesion, labels, gods, surprises, detect, tokens, '.', suggested_questions=questions)
    Path('graphify-out/GRAPH_REPORT.md').write_text(report, encoding='utf-8')
    to_json(G, communities, 'graphify-out/graph.json')
    
    analysis = {
        'communities': {str(k): v for k, v in communities.items()},
        'cohesion': {str(k): v for k, v in cohesion.items()},
        'gods': gods,
        'surprises': surprises,
        'questions': questions,
    }
    Path('graphify-out/.graphify_analysis.json').write_text(json.dumps(analysis, indent=2), encoding='utf-8')
    print(f"Graph: {G.number_of_nodes()} nodes, {G.number_of_edges()} edges, {len(communities)} communities")
    print("Temporary outputs written to graphify-out/.")

if __name__ == '__main__':
    main()
