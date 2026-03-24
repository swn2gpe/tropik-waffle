import codecs
import re

file_path = 'templates/menu.html.twig'

with codecs.open(file_path, 'r', 'utf-8') as f:
    text = f.read()

# Fix encoding issues from previous bash/powershell strings
replacements = {
    'CafÃ©': 'Café',
    'ThÃ©': 'Thé',
    'SalÃ©es': 'Salées',
    'SucrÃ©es': 'Sucrées',
    'pÃ©can': 'pécan',
    'PÃ¢te': 'Pâte',
    'GlaÃ§ons': 'Glaçons',
    'â€¢': '•',
    'â˜•': '☕',
    'Ã®les': 'îles',
    'Ã©': 'é',
    'Ã¨': 'è',
    'Ã ': 'à',
    'ðŸ¤': '🤍',
    'â ': '⭐',
}

for bad, good in replacements.items():
    text = text.replace(bad, good)

# Fix the condition array so only coffee/tea gets "Personnaliser"
# Remove "Jus" and "Eau" from being barista drinks so they fall back to boissons_industrielles
old_cond = "item.name starts with 'Café' or item.name starts with 'Cappuccino' or item.name starts with 'Latte' or item.name starts with 'Jus' or item.name starts with 'Eau' or item.name matches '/(Thé|Tea)/i'"
new_cond = "item.name starts with 'Café' or item.name starts with 'Cappuccino' or item.name starts with 'Latte' or item.name matches '/(Thé|Tea)/i' or item.name starts with 'Chocolat'"
text = text.replace(old_cond, new_cond)

with codecs.open(file_path, 'w', 'utf-8') as f:
    f.write(text)
