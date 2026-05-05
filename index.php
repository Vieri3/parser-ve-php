<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Parser VE</title>
    <link rel="icon" type="image/svg+xml" href="https://www.virtual-economics.eu/public/journals/1/favicon_en_US.png" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<style>
    .loading-block {
    position: fixed;
    z-index: 10;
    top: 0;
    bottom: 0;
    right: 0;
    left: 0;
    background-color: rgba(0, 0, 0, .8);
    display: none;
    justify-content: center;
    align-items: center;
    color: red;
    font-size: 5vh;
    cursor: wait;
}
</style>
<body class="bg-dark text-light font-monospace">
    <div class="loading-block">Loading...</div>

    <div id="loading" class="text-center mt-5">
        <h2>Загрузка данных...</h2>
        <div class="fs-4 text-success" id="status">Идёт загрузка...</div>
        <div class="spinner-border text-light mt-4" role="status"></div>
    </div>

    <div id="content" class="container" style="display: none;">
        <!-- Сюда придёт готовая таблица -->
    </div>

<script>
    let index = 0;
    const statusEl = document.getElementById('status');
    // Массив фраз
    const messages = [
        "Идёт загрузка...",
        "Подождите ещё чуть-чуть",
        "Вот-вот и загрузилось",
        "Осталось совсем недолго",
        "Ещё немного и покажем таблицу",
        "Воодушевлённо ждем и надеемся",
        "Люк Скайвокер тоже ждал встречи с отцом",
        "Кстати, как там с погодой на улице?",
        "Да уж... парсинг дело такое :)",
        "Первым делом, первым делом..."
    ];
    // вывод сообщений
    function changeMessage() {
        statusEl.textContent = messages[index];
        index = (index + 1) % messages.length;
    }
    // функция для загрузки файла
    function downloadFile(file_name, file_data, format) {
        const mime_type = 'text/plain';
        const file_extension = format;
        const blob = new Blob([file_data], { type: mime_type });
        const url = URL.createObjectURL(blob);
        const link = document.createElement('a');
        link.href = url;
        link.download = file_name + '.' + file_extension
        // эмулируем клик и очищаем память
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
        URL.revokeObjectURL(url)
    };
    // отправка запроса для получения RDF Article
    async function getArticleRdf(url_article) {
        const data_url = {url: url_article};
        document.querySelector('.loading-block').style.display = 'flex';
        try{
            const res = await fetch('article.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify(data_url)
            });
            if (!res.ok) { throw new Error(`HTTP error! status: ${res.status}`) };
            const data = await res.json();
            downloadFile(data.file_name, data.str_data_out, 'rdf');
        }catch(err){
            console.error(err)
            alert('Не удалось связаться с сервером');
        }finally{
            document.querySelector('.loading-block').style.display = 'none';
        };
    };
    // отправка запроса для получения XML Journale
    async function getJournaleXml(obj_journale) {
        const data_obj_journale = {obj_journale: obj_journale};
        document.querySelector('.loading-block').style.display = 'flex';
        try{
            const res = await fetch('journale.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify(data_obj_journale)
            });
            if (!res.ok) { throw new Error(`HTTP error! status: ${res.status}`) };
            const data = await res.json();
            downloadFile(data.file_name, data.str_data_out, 'xml');
        }catch(err){
            console.error(err)
            alert('Не удалось связаться с сервером');
        }finally{
            document.querySelector('.loading-block').style.display = 'none';
        };
    };
    // Запускаем AJAX-запрос сразу после загрузки страницы
    async function getTable() {
        try{
            const res = await fetch('table.php');
            if (!res.ok) { throw new Error(`HTTP error! status: ${res.status}`) };
            const html = await res.text();
            document.getElementById('loading').style.display = 'none';
            document.getElementById('content').innerHTML = html;
            document.getElementById('content').style.display = 'block';

            const buttons = document.querySelectorAll('.btn-article');
            buttons.forEach(btn => {
                btn.addEventListener('click', function() {
                    getArticleRdf(this.dataset.urlArticle);
                })
            });

            const btns_journale = document.querySelectorAll('.btn-journale');
            btns_journale.forEach(btn => {
                btn.addEventListener('click', function() {
                    getJournaleXml(this.dataset.objJournale);
                })
            });
        }catch(err){
            console.error('Ошибка:', err);
            statusEl.textContent = 'Ошибка при загрузке данных';
        }

    };
    // Меняем сообщение каждые 2 секунды
    setInterval(changeMessage, 2000);

    document.addEventListener("DOMContentLoaded", getTable);

</script>

</body>
</html>