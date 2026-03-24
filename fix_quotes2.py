import re

with open('templates/menu.html.twig', 'r', encoding='utf-8', errors='ignore') as f:
    lines = f.readlines()

new_lines = []
for i, line in enumerate(lines):
    if "openCustomModal" in line and ("? 'boissons' : 'boissons_industrielles'" in line):
        indent = line[:len(line) - len(line.lstrip())]
        new_lines.append(indent + "{% set drinkCat = item.name starts with 'Café' or item.name starts with 'Cappuccino' or item.name starts with 'Latte' or item.name starts with 'Jus' or item.name starts with 'Eau' or item.name matches '/(Thé|Tea)/i' ? 'boissons' : 'boissons_industrielles' %}\n")
        new_lines.append(indent + '''<button class="add-btn" data-modal-name="{{ item.name|e('html_attr') }}" onclick="openCustomModal('{{ item.name|e('js') }}', '{{ item.image|e('js') }}', '{{ item.price|e('js') }}', '{{ item.description|e('js') }}', '{{ drinkCat|e('js') }}')">&#x1F6D2; Personnaliser</button>\n''')
    elif "openCustomModal" in line and "? 'milkshakes' : 'gaufres_sucrees'" in line:
        indent = line[:len(line) - len(line.lstrip())]
        new_lines.append(indent + "{% set dessertCat = 'Milkshake' in item.name ? 'milkshakes' : 'gaufres_sucrees' %}\n")
        new_lines.append(indent + '''<button class="add-btn" data-modal-name="{{ item.name|e('html_attr') }}" onclick="openCustomModal('{{ item.name|e('js') }}', '{{ item.image|e('js') }}', '{{ item.price|e('js') }}', '{{ item.description|e('js') }}', '{{ dessertCat|e('js') }}')">&#x1F6D2; Personnaliser</button>\n''')
    else:
        new_lines.append(line)

with open('templates/menu.html.twig', 'w', encoding='utf-8') as f:
    f.writelines(new_lines)
