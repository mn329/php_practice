<?php
// MAMP で travel_plan_laravel/ にアクセスしたときに public/ へ移動する
// MAMP は初期設定で mod_rewrite が無効なので、index.php を付けた URL にする（有効でもそのまま動く）
header('Location: public/index.php/');
exit;
