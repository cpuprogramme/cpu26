# cpuSearch

Plugin Dotclear qui remplace le filtre de la page de recherche (`?q=…`).

- Sans accents ni majuscules : « monetique » trouve « Monétique ».
- Tous les mots doivent être présents ; ils peuvent se répartir entre série, titre et texte.
- `{{tpl:CpuSearchSeries}}` affiche des liens vers les séries dont le nom correspond.

## Ordre des résultats

À rang égal, le plus récent d'abord.

1. Billets d'une série dont le nom correspond
2. Titre d'une émission (catégorie `Programmes` et ses sous-catégories)
3. Titre d'un autre billet ou d'une page
4. Contenu d'un billet appartenant à une série
5. Contenu d'une émission
6. Contenu d'un autre billet ou d'une page

## Limites

- Les mots de moins de 3 lettres ne sont pas indexés par Dotclear. Seuls (« IA »), ils sont
  cherchés comme mots entiers dans les noms ; accompagnés d'un mot plus long, ils sont ignorés.
- Ni fautes de frappe ni pluriels : un mot est cherché tel quel, y compris à l'intérieur d'un autre.
- Les mots-clés (tags) ne sont pas cherchés.
- Chaque recherche relit tous les billets publiés (pas d'index dédié).

## Installation

Copier ce dossier dans `plugins/cpuSearch` de Dotclear (2.40 ou plus), puis mettre à jour le thème.
