<?php

header('Content-Type: application/json');

require_once 'simple_html_dom.php';
require_once 'utils.php';
require_once 'utils_xml.php';

// Чтобы получить доступ к данным, нужно выполнить декодирование (json_decode) дважды.
// пересмотреть приход данных с фронтенда возможн опосылать на сервер через Formdata() а рендерить не с сервера а с массива js
$data = json_decode(file_get_contents('php://input'), true);
$obj_journale = json_decode($data['obj_journale'], true);   

// ====================================
// данные Journale из TABLE
// ====================================
$title_journale = $obj_journale['title_journale'];
$url_journale =  $obj_journale['url_journale'];
$published_journale = $obj_journale['published_journale'];
$array_urls_articles = $obj_journale['array_urls_articles'];
$quantity_artlicles = count($array_urls_articles);

// ====================================
// open tag <ici-import>
// ====================================
$STR_DATA_XML = '<?xml version="1.0" encoding="UTF-8"?><ici-import xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance" xsi:noNamespaceSchemaLocation="https://journals.indexcopernicus.com/ic-import.xsd"><journal issn="2657-4047"/>';

// ===========================================
// открываем тег <issue> 
// ===========================================
//формируем данные для issue
preg_match_all('/\d+/', $title_journale, $matches);
$issue_volume = strval($matches[0][0]); 
$issue_number = strval($matches[0][1]);
$year = strval($matches[0][2]); 
$issue = '<issue number="' . $issue_number . '" volume="' . $issue_volume . '" year="' . $year . '" publicationDate="' . $published_journale . '" numberOfArticles="' . $quantity_artlicles . '">';
$STR_DATA_XML .= $issue;

// пропускаем через цикл все ссылки Article [ $array_urls_articles ]
for ($k = 0; $k < $quantity_artlicles; $k++) {
    // присваиваем переменной одну из ссылок article находящихся в journale 
    $url_article = $array_urls_articles[$k]['url_article'];
    // парсим Article данные
    $html = file_get_html($url_article);

    dataVerification($html, 'Не удалось загрузить страницу');

    // ====================================
    // open tag <article> 
    // ====================================
    $ARTICLE = '<article><type>ORIGINAL_ARTICLE</type>';

    $language_version = getLanguageVersionXml($html, $published_journale);

    $authors = getAuthorsXml($html);

    $references = getReferencesXml($html);
    
    // собираем Article -> АRTICLE состоит из 3-х элементов <language_version>, <authors>, <references>
    $ARTICLE .= $language_version . $authors . $references;

    // ====================================
    // close tag <article> 
    // ====================================
    $ARTICLE .= '</article>';

    // ====================================
    // добавляем в документ XML по одной статье (article)
    // ====================================
    $STR_DATA_XML .= $ARTICLE;
};

// ====================================
// close tag </issue> </ici-import> - это уже и есть финальный строковый XML 
// ====================================
$STR_DATA_XML .= '</issue></ici-import>';

// ====================================
// Формируем название файла
// ====================================
$FILE_NAME = 'copernicus-issue-VE-' . $year . '-' . $issue_volume . '-' . $issue_number;

// ===================================
// Формируем ответ JSON
// ===================================
sendDataFn($FILE_NAME,  $STR_DATA_XML);