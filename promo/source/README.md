# Ролик aru.asia

Нужны Google Chrome, Node 22+ и ffmpeg. Запускать из этой папки, сначала `export W=$TMPDIR`.

- `index.html` монтаж: расписание сцен в `SC`, анимация в `F`, тексты в `scene(...)`
- `seq/` кадры настоящих действий на сайте, `data.js` их количество и время
- `rec.mjs` съёмка этих кадров с копии сайта на демоданных (адрес в `lib.mjs`). С рабочей базы не снимать: там анкеты людей
- `node still.mjs папка 3 12 25` стоп-кадры на нужных секундах
- `node render.mjs 0 10 папка` часть 0 из 10 всех кадров, части запускать параллельно
- `node music.mjs`, затем `zsh master.sh` музыка и звуки
- `zsh encode.sh папка ../portfolio/zshotaeff-case-aru.mp4` сборка
- `node cover.mjs` обложка
