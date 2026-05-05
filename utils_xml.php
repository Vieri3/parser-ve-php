<?php

// функции принимает строку и декодирует символы
function getDecodedXml(string $str)
{
    $replacementsXml = [
        '"' => "&quot;",
        "'" => "&apos;",
        "&" => "&amp;",
        "<" => "&lt;",
        ">" => "&gt;"
    ];
    return str_replace(array_keys($replacementsXml), array_values($replacementsXml), $str);
};
// функция получает данные <refrence> без нумерации списка (убирает сначала все цифры и пробелы)
function getDataWithOutNumXml(string $str)
{
    return trim(preg_replace('/^[0-9.\s]*/', '', $str));
};
// функция для парсинга для документа XML
function getParsedElementXml(object $body_search, string $attr_search, int $el_idx, string $data_search): string
{
    $el_search = $body_search->find($attr_search, $el_idx);
    if ($el_search) {
        // Если элемент есть, достаем данные
        return getDecodedXml(trim($el_search->attr[$data_search]));
    } else {
        return '';
    };
};
// функция для формирования данных блока Keywords
function getKeywordsXml(object $body_search): string
{
    if ($body_search->find('meta[name="citation_keywords"]')) {
        // определяем количество keywords
        $quantity_keywords = count($body_search->find('meta[name="citation_keywords"]'));
        // собираем <keywords>
        $keywords = '<keywords>';
        for ($i = 0; $i < $quantity_keywords; $i++) {
            $keyword = getParsedElementXml($body_search, 'meta[name="citation_keywords"]', $i, 'content');
            // для таких ситуаций как в https://www.virtual-economics.eu/index.php/VE/article/view/341  (некое исключение)
            // когда в одной строке (digital technology usage; digital transformation strategy; organizational agility; firm performance; PLS-SEM)
            $keyword_mini_mass = explode(';', $keyword);
            foreach ($keyword_mini_mass as $kwd) {
                $keywords .= '<keyword>' . trim($kwd) . '</keyword>';
            };
        };
        $keywords .= '</keywords>';
        return $keywords;
    } else {
        return '<keywords></keyword>';
    };
};
// функция для формирования данных блока Authors
function getAuthorsXml(object $body_search): string
{
    if ($body_search->find('meta[name="DC.Creator.PersonalName"]')) {
        // определяем количество авторов
        $quantity_authors = count($body_search->find('meta[name="DC.Creator.PersonalName"]'));
        // собираем <authors>
        $authors = '<authors>';
        for ($i = 0; $i < $quantity_authors; $i++) {
            $name = '';
            $surname = '';
            $email = '';

            $full_name = getParsedElementXml($body_search, 'span.name', $i, 'data-names');
            if ($full_name) {
                $full_name_mass = explode(',', $full_name);
                $name = $full_name_mass[0];
                $surname = $full_name_mass[1];
            };

            $email_data = getParsedElementXml($body_search, 'span.name', $i, 'data-emid');
            if ($email_data) {
                $email = getDecryptedEmail($email_data);
            };

            $order = $i + 1;
            $institute_affiliation = getParsedElementXml($body_search, 'meta[name="citation_author_institution"]', $i, 'content');
            $role = 'AUTHOR';
            $ORCID = getParsedElementXml($body_search, 'span.orcid a', $i, 'href');
            $author = '<author>' . '<name>' . $name . '</name>' . '<surname>' . $surname . '</surname>' . '<email>' . $email . '</email>' . '<order>' . $order . '</order>' . '<instituteAffiliation>' . $institute_affiliation . '</instituteAffiliation>' . '<role>' . $role . '</role>' . '<ORCID>' . $ORCID . '</ORCID>' . '</author>';
            $authors .= $author;
        };
        $authors .=  '</authors>';
        return $authors;
    } else {
        return '<authors></authors>';
    };
};
// функция для формирования данных блока Referenes
function getReferencesXml(object $body_search): string
{
    if ($body_search->find('meta[name="citation_reference"]')) {
        // определяем количество Рекомендаций
        $quantity_references = count($body_search->find('meta[name="citation_reference"]'));
        $references = '<references>';
        for ($i = 0; $i < $quantity_references; $i++) {
            $unparsed_content_data = getParsedElementXml($body_search, 'meta[name="citation_reference"]', $i, 'content');
            $unparsed_content = getDataWithOutNumXml($unparsed_content_data);
            $order = $i + 1;
            $reference = '<reference><unparsedContent>' . $unparsed_content . '</unparsedContent><order>' . $order . '</order><doi/></reference>';
            $references .= $reference;
        };
        $references .=  '</references>';
        return $references;
    } else {
        return '<references></references>';
    };
};
// функция для формирования данных блока LanguageVersion
function getLanguageVersionXml(object $body_search, string $global_publication_date): string
{
    $language_version = '<languageVersion language="en">';
    // собираем <languageVersion>
    $title = getParsedElementXml($body_search, 'meta[name="DC.Title"]', 0, 'content');
    $abstract = getParsedElementXml($body_search, 'meta[name="DC.Description"]', 0, 'content');
    $page_from = getParsedElementXml($body_search, 'meta[name="citation_firstpage"]', 0, 'content');
    $page_to = getParsedElementXml($body_search, 'meta[name="citation_lastpage"]', 0, 'content');
    $doi = getParsedElementXml($body_search, 'meta[name="citation_doi"]', 0, 'content');
    $language_version .= '<title>' . $title . '</title>' . '<abstract>' . $abstract . '</abstract>' . '<publicationDate>' . $global_publication_date . '</publicationDate>' . '<pageFrom>' . $page_from . '</pageFrom>' . '<pageTo>' . $page_to . '</pageTo>' . '<doi>' . $doi . '</doi>';

    $keywords = getKeywordsXml($body_search);

    // добавляем <keywords> в <languageVersion>
    $language_version .= $keywords;

    $language_version .= '</languageVersion>';
    return $language_version;
};
