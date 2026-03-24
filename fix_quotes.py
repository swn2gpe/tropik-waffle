import re

with open('templates/menu.html.twig', 'r', encoding='utf-8') as f:
    content = f.read()

# Fix boissons
content = re.sub(
    r'<button class="add-btn" data-modal-name="\{\{ item\.name\|e\('html_attr'\) \}\}" onclick="openCustomModal\('\{\{ item\.name\|e\('js'\) \}\}', '\{\{ item\.image\|e\('js'\) \}\}', '\{\{ item\.price\|e\('js'\) \}\}', '\{\{ item\.description\|e\('js'\) \}\}', '\{\{ item\.name starts with [^)]+\)'\)">&#x1F6D2; Personnaliser</button>',
    r'''{% set drinkCat = (item.name starts with 'Café' or item.name starts with 'Cappuccino' or item.name starts with 'Latte' or item.name starts with 'Jus' or item.name starts with 'Eau' or item.name matches '/(Thé|Tea)/i') ? 'boissons' : 'boissons_industrielles' %}
                            <button class="add-btn" data-modal-name="{{ item.name|e('html_attr') }}" onclick="openCustomModal('{{ item.name|e('js') }}', '{{ item.image|e('js') }}', '{{ item.price|e('js') }}', '{{ item.description|e('js') }}', '{{ drinkCat|e('js') }}')">&#x1F6D2; Personnaliser</button>''',
    content,
    flags=re.DOTALL
)

with open('templates/menu.html.twig', 'w', encoding='utf-8') as f:
    f.write(content)
