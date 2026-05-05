<?php

require_once 'simple_html_dom.php';

$DATA_URLS = [];

$html = file_get_html('https://www.virtual-economics.eu/index.php/VE/issue/archive');

if ($html) {
    foreach ($html->find('a.title') as $element) {
        $DATA_URLS[] = [
            'title_journale' => trim($element->plaintext),
            'url_journale' => trim($element->href),
            'published_journale' => '',
            'array_urls_articles' => []
        ];
    }

    for ($i = 0; $i < count($DATA_URLS); $i++) {
        $html_journale = file_get_html($DATA_URLS[$i]['url_journale']);
        if ($html_journale) {
            $published_journale = trim($html_journale->find('span.value', 0)->plaintext);
            $DATA_URLS[$i]['published_journale'] = $published_journale;
            foreach ($html_journale->find('h3.title a') as $el) {
                $DATA_URLS[$i]['array_urls_articles'][] = [
                    'title_article' => trim($el->plaintext),
                    'url_article' => trim($el->href)
                ];
            }
        }
    }
} else {
    echo '<p class="text-danger">Не удалось загрузить главную страницу</p>';
    exit;
}
?>

<table class="table table-dark table-striped">
    <thead>
        <tr>
            <th>Journales</th>
            <th>Articles</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($DATA_URLS as $journale) { ?>
            <tr>
                <td>
                    <a class="link-success" href="<?php echo htmlspecialchars($journale['url_journale']); ?>" target="_blank">
                        <?php echo htmlspecialchars($journale['title_journale']); ?>
                    </a>
                    <button data-obj-journale="<?php echo htmlspecialchars(json_encode($journale)); ?>" class="btn-journale btn btn-sm btn-outline-warning my-2">journale.xml</button>
                </td>
                <td>
                    <?php foreach ($journale['array_urls_articles'] as $article) { ?>
                        <div class="my-2">
                            <a class="link-success" href="<?php echo htmlspecialchars($article['url_article']); ?>" target="_blank">
                                <?php echo htmlspecialchars($article['title_article']); ?>
                            </a>
                            <button data-url-article="<?php echo htmlspecialchars($article['url_article']); ?>" class="btn-article btn btn-sm btn-outline-warning m-2">article.rdf</button>
                        </div>
                    <?php } ?>
                </td>
            </tr>
        <?php } ?>
    </tbody>
</table>