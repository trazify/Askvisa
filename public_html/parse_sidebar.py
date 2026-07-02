import re

with open('b2b/crm/styles.css', 'r', encoding='utf-8') as f:
    content = f.read()

# Normalize spacing
content_clean = re.sub(r'/\*.*?\*/', '', content, flags=re.DOTALL)

# Simple block parser
stack = []
blocks = []
current_media = "Global"

pos = 0
n = len(content_clean)
while pos < n:
    char = content_clean[pos]
    if char == '{':
        # Find selector before '{'
        start_sel = pos - 1
        while start_sel >= 0 and content_clean[start_sel] not in ('}', '{', ';'):
            start_sel -= 1
        selector = content_clean[start_sel+1:pos].strip()
        stack.append((selector, pos))
    elif char == '}':
        if stack:
            selector, start_pos = stack.pop()
            block_body = content_clean[start_pos+1:pos].strip()
            
            # Check if this is a media query or a style rule
            parent_media = "Global"
            for s, _ in stack:
                if s.startswith('@media'):
                    parent_media = s
            
            blocks.append({
                'media': parent_media,
                'selector': selector,
                'body': block_body
            })
    pos += 1

for b in blocks:
    if '.sidebar' in b['selector']:
        print(f"Media: {b['media']}\nSelector: {b['selector']}\nBody:\n{b['body']}")
        print("-" * 50)
