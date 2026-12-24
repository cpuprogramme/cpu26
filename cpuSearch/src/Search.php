<?php

declare(strict_types=1);

namespace Dotclear\Plugin\cpuSearch;

use ArrayObject;
use Dotclear\App;
use Dotclear\Helper\Html\Html;

/**
 * Remplace le filtre « post_words LIKE … » de Dotclear sur la page de recherche.
 */
class Search
{
    /** Catégorie des émissions (sous-catégories comprises) */
    private const SHOWS = 'Programmes';

    /** @var array<string, array{ids: int[], series: string[]}> */
    private static array $cache = [];

    public static function beforeGetPosts(ArrayObject $params): string
    {
        if (!App::url()->isType('search') || !is_string($params['search'] ?? null) || $params['search'] === '') {
            return '';
        }

        $ids = self::find($params['search'])['ids'];

        // Sans « search », le cœur n'applique plus son propre filtre
        unset($params['search']);
        $params['post_type'] = ['post', 'page'];

        if ($ids === []) {
            // Un post_id vide serait ignoré et renverrait tout le blog
            $params['sql'] = ($params['sql'] ?? '') . ' AND 1 = 0 ';

            return '';
        }

        $params['post_id'] = $ids;

        // Uniquement des entiers : rien à échapper
        $order = 'CASE P.post_id';
        foreach ($ids as $rank => $id) {
            $order .= ' WHEN ' . $id . ' THEN ' . $rank;
        }
        $params['order'] = $order . ' END';

        return '';
    }

    /**
     * Billets trouvés, du plus pertinent au moins pertinent, et séries dont le nom correspond.
     * À pertinence égale, le plus récent d'abord.
     *
     * Rangs : 0 nom de série, 1 titre d'émission, 2 titre d'un autre billet ou d'une page,
     * puis contenus : 3 billets d'une série, 4 émissions, 5 autres.
     *
     * @return array{ids: int[], series: string[]}
     */
    public static function find(string $search): array
    {
        if (isset(self::$cache[$search])) {
            return self::$cache[$search];
        }

        $query  = new Query($search);
        $tiers  = array_fill(0, 6, []);
        $series = [];

        if ($query->words !== []) {
            // Statut, date et mot de passe sont filtrés par le cœur
            $posts = App::blog()->getPosts([
                'post_type'  => ['post', 'page'],
                'no_content' => true,
                'columns'    => ['post_words'],
                'order'      => 'post_dt DESC, P.post_id DESC',
            ]);

            while ($posts->fetch()) {
                $title     = (string) $posts->post_title;
                $category  = (string) $posts->cat_url;
                $is_show   = $category === self::SHOWS || str_starts_with($category, self::SHOWS . '/');
                $in_series = [];
                $found     = [];

                foreach (App::meta()->getMetaArray($posts->post_meta)['serie'] ?? [] as $name) {
                    $name = (string) $name;
                    $in_series[] = $name;
                    if ($query->matches($name)) {
                        $found[$name]  = true;
                        $series[$name] = true;
                    }
                }

                // Les mots peuvent être répartis entre série, titre et texte
                $everything = implode(' ', [...$in_series, $title, (string) $posts->post_words]);

                $tier = match (true) {
                    $found !== []                                  => 0,
                    $query->matches($title)                        => $is_show ? 1 : 2,
                    !$query->short && $query->matches($everything) => $in_series !== [] ? 3 : ($is_show ? 4 : 5),
                    default                                        => null,
                };

                if ($tier !== null) {
                    $tiers[$tier][] = (int) $posts->post_id;
                }
            }
        }

        return self::$cache[$search] = [
            'ids'    => array_merge(...$tiers),
            'series' => array_map('strval', array_keys($series)),
        ];
    }

    /**
     * {{tpl:CpuSearchSeries}} : liens vers les séries dont le nom correspond.
     */
    public static function templateSeries(ArrayObject $attr): string
    {
        return '<?php echo ' . self::class . '::renderSeries(); ?>';
    }

    public static function renderSeries(): string
    {
        $search = (string) (App::frontend()->search ?? '');
        $series = $search === '' ? [] : self::find($search)['series'];

        if ($series === []) {
            return '';
        }

        $items = '';
        foreach ($series as $name) {
            $url = App::blog()->url() . App::url()->getURLFor('serie', rawurlencode($name));
            $items .= '<li><a href="' . Html::escapeHTML($url) . '">' . Html::escapeHTML($name) . '</a></li>';
        }

        return '<nav class="search-series" aria-label="Séries correspondantes">'
            . '<h3>Séries correspondantes</h3><ul>' . $items . '</ul></nav>';
    }
}
