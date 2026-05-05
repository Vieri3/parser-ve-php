<?php

header('Content-Type: application/json');

require_once 'simple_html_dom.php';
require_once 'utils.php';
require_once 'utils_rdf.php';

// Получаем данные из POST-запроса
$data = json_decode(file_get_contents('php://input'), true);

// Проверяем, пришла ли строка
dataVerification($data['url'], 'URL не передан');

// Парсим страницу
$html = file_get_html($data['url']);

// ===============================
// Здесь происходит магия парсинга
// ===============================

// название типа шаблона
$template_type = 'ReDIF-Article 1.0';
// формируем данные авторов 
$authors = getBlockAuthorsRdf($html);
$title = getParsedElementRdf($html, 'meta[name="DC.Title"]', 0, 'content');
$abstract = getParsedElementRdf($html, 'meta[name="DC.Description"]', 0,'content');
// формируем данные keywords
$keywords = getKeywordsRdf($html);

$journal = getParsedElementRdf($html, 'meta[name="citation_journal_title"]', 0, 'content');
$pages = getParsedElementRdf($html, 'meta[name="DC.Identifier.pageNumber"]', 0, 'content');
$volume = getParsedElementRdf($html, 'meta[name="DC.Source.Volume"]', 0, 'content');
$issue = getParsedElementRdf($html, 'meta[name="DC.Source.Issue"]', 0, 'content');

$year = getDateRdf($html)['year'];
$month = getDateRdf($html)['month'];

$doi = getParsedElementRdf($html, 'meta[name="DC.Identifier.DOI"]', 0, 'content');
$file_url = getParsedElementRdf($html, 'meta[name="citation_pdf_url"]', 0, 'content');
$file_format = getParsedElementRdf($html, 'meta[name="DC.Format"]', 0, 'content');
$number_article = getDataInStaplesRdf($doi);

// формируем название файла
$FILE_NAME = 'VE_' . $volume . '_' . $issue . '_' . $year . '_' . $number_article . '_' . $pages;
// тело файла
$STR_DATA_RDF = getDataOutRdf($template_type, $authors, $title, $abstract, $keywords, $journal, $pages, $volume, $issue, $year, $month, $doi, $file_url, $file_format);

// ======================
// Формируем ответ JSON
// ======================
sendDataFn($FILE_NAME,  $STR_DATA_RDF);