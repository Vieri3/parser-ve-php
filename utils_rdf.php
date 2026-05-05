<?php

// функции принимает строку и декодирует символы
function getDecodedRdf(string $str)
{
    $replacementsRdf = [
        "&#039;" => "'",
        "&amp;" => "&",
        "M&amp;A" => "M&A",
        "&quot;" => '"',
        "&nbsp;" => " ",
    ];
    return str_replace(array_keys($replacementsRdf), array_values($replacementsRdf), $str);
};
// функция которая вытягивает значение из скобок
function getDataInStaplesRdf(string $str)
{
    preg_match('#\((.*?)\)#', $str, $match);
    return $match[1];
};
// функция переводит из числового месяца в словарный 
function getNameOfTheMonthRdf(string $num): string
{
    $month_arr = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];
    return $month_arr[intval($num) - 1];
};
// функция для парсинга для документа RDF
function getParsedElementRdf(object $body_search, string $attr_search, int $el_idx, string $data_search): string
{
    $el_search = $body_search->find($attr_search, $el_idx);
    if ($el_search) {
        // Если элемент есть, достаем данные
        return trim($el_search->attr[$data_search]);
    } else {
        return '';
    };
};
// функция для формирования данных блока Authors
function getBlockAuthorsRdf(object $body_search): string
{
    if ($body_search->find('meta[name="DC.Creator.PersonalName"]')) {
        // определяем количество авторов
        $quantity_authors = count($body_search->find('meta[name="DC.Creator.PersonalName"]'));
        // создаем текстовый блок для авторов т.к. авторов бывает разное количество а вставить этот блок нужно в строку
        $block_data_authors = '';
        // проходимся циклом пор всем авторам и достаем данные
        for ($i = 0; $i < $quantity_authors; $i++) {
            // Имя автора
            $author_name = getParsedElementRdf($body_search, 'meta[name="DC.Creator.PersonalName"]', $i, 'content');
            // почта автора 
            $author_email = getParsedElementRdf($body_search, 'span.name', $i, 'data-emid');
            if ($author_email) {
                $author_email = getDecryptedEmail($author_email);
            };
            //author_workplace_name
            $author_workplace_name = getParsedElementRdf($body_search, 'meta[name="citation_author_institution"]', $i, 'content');
            //собираем строку ОПРЕДЕЛЕННОГО ВИДА для добавления в документ
            $block_data_authors .= 'Author-Name: ' . $author_name . PHP_EOL . 'Author-Email: ' . $author_email . PHP_EOL . 'Author-Workplace-Name: ' . $author_workplace_name . PHP_EOL;
        }
        return $block_data_authors;
    } else {
        return '';
    }
};
// функция для формирования данных блока Keywords
function getKeywordsRdf(object $body_search): string
{
    if ($body_search->find('meta[name="DC.Subject"]')) {
        // опеделяем количество keywords
        $quantity_keywords = count($body_search->find('meta[name="DC.Subject"]'));
        $keywords = '';
        for ($i = 0; $i < $quantity_keywords; $i++) {
            $keywords .= getParsedElementRdf($body_search, 'meta[name="DC.Subject"]', $i, 'content') . ", ";
        }
        $keywords = substr($keywords, 0, -2);
        return $keywords;
    } else {
        return '';
    };
};
// функция для формирования данных Date (месяц и год)
function getDateRdf(object $body_search): array
{
    if ($body_search->find('meta[name="DC.Date.created"]')) {
        $date = getParsedElementRdf($body_search, 'meta[name="DC.Date.created"]', 0, 'content');
        $year = substr($date, 0, 4);
        $month_number = substr($date, 5, 7);
        $month = getNameOfTheMonthRdf($month_number);
        return ['year' => $year, 'month' => $month];
    } else {
        return ['year' => '', 'month' => ''];
    };
}
// функция формирует строку ответа для файла 
function getDataOutRdf(string $template_type, string $authors, string $title, string $abstract, string $keywords, string $journal, string $pages, string $volume, string $issue, string $year, string $month, string $doi, string $file_url, string $file_format)
{
    $str_data = 'Template-Type: ' . $template_type . PHP_EOL . $authors . 'Title: ' . $title . PHP_EOL . 'Abstract: ' . $abstract . PHP_EOL . 'Keywords: ' . $keywords . PHP_EOL . "Journal: " . $journal . PHP_EOL . "Pages: " . $pages . PHP_EOL . "Volume: " . $volume . PHP_EOL . "Issue: " . $issue . PHP_EOL . "Year: " . $year . PHP_EOL . "Month: " . $month . PHP_EOL . "DOI: " . $doi . PHP_EOL . "File-URL: " . $file_url . PHP_EOL . "File-Format: " . $file_format . PHP_EOL . "Handle: RePEc:aid:journl:v:" . $volume . ":y:" . $year . ":i:" . $issue . ":p:" . $pages;
    // пропускаем через функцию устраняем некореектные знаки при кодировании
    $str_data_out = getDecodedRdf($str_data);
    return $str_data_out;
}
