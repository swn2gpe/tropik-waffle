import codecs

text = codecs.open('templates/menu.html.twig', 'r', 'utf-8').read()

old = "item.name starts with 'Café' or item.name starts with 'Cappuccino' or item.name starts with 'Latte' or item.name matches '/(Thé|Tea)/i' or item.name starts with 'Chocolat' or item.name starts with 'Flat'"

new = "item.name starts with 'Café' or item.name starts with 'Cappuccino' or item.name starts with 'Latte' or item.name matches '/(Thé|Tea)/i' or item.name starts with 'Chocolat' or item.name starts with 'Flat' or item.name starts with 'Mocha' or item.name starts with 'Viennois' or item.name starts with 'Infusion' or item.name starts with 'L\\'Ordinaire'"

text = text.replace(old, new)

codecs.open('templates/menu.html.twig', 'w', 'utf-8').write(text)
print("Done")
