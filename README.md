## アプリケーション名
coachtech 勤怠管理アプリ

## 環境構築
1. GitHubよりデータを取得する
    ```
    $ git clone git@github.com:Atsu-su/attendance.git  
    $ cd attendance/src  
    $ cp -p .env.example .env  
    ```

2. .envファイルの修正  

    APP_NAME=Attendance  
    ...  
    DB_HOST=mysql  
    DB_DATABASE=laravel_db  
    DB_USERNAME=laravel_user  
    DB_PASSWORD=laravel_pass  
    ...  
    MAIL_FROM_ADDRESS=`attendance@example.com`  

3. コンテナの作成  
    ```
    $ docker-compose up -d  
    ```
    ※MySQLが起動しない場合、以下のコマンドでMySQLのdataフォルダを削除し、  
    3.のコマンドを実行する
    ```
    $ pwd
    /（インストールしたディレクトリ）/attendance/src
    $ cd ../docker/mysql
    $ rm -rf data
    ```

4. laravelの各種設定
    ```
    $ docker-compose exec php bash  
    # chown www-data:www-data -R storage  
    # composer install  
    # art key:generate  
    # art migrate  
    # art db:seed  
    # exit
    ```

5. ブラウザにてアクセス

    ブラウザを使い、http://localhost/login にアクセスする。  
    使用するユーザはhttp://localhost:8080 からlaravel_db内のusersテーブル  
    （ユーザの場合）またはadminsテーブル（管理者の場合）から選んで  
    使用すること。パスワードはpasswordである  

6. テスト環境の設定
    ```
    $ docker-compose exec mysql bash  
    # mysql -u root -p  
    Enter password: （rootのパスワード:root）
    mysql> create database test_laravel_db;  
    mysql> grant all privileges on test_laravel_db . * to 'laravel_user'@'%';  
    mysql> flush privileges;  
    mysql> exit;  
    # exit  
    $ docker-compose exec php bash  
    # art migrate --env=testing  
    ```

7. テストの実施

    ※実行確認をすること

    ```
    $ cd  /（インストールしたディレクトリ）/attendance/src  
    $ docker-compose exec php bash  
    # art test

    （テストに失敗する場合、以下のシェルを実行）
    # ./test.sh  
    ```

（注意点）
- MYSQLのタイムゾーン設定はデフォルトである。（Asia/Tokyoではない）

## 使用技術(実行環境)
Laravel Framework 8.83.8  
Composer version 2.7.9  
PHP version 7.4.9  
nginx 1.21.1  
mysql 8.0.26  

## ER図
![ER図](./img/ER_diagram.jpg "ER図")

## 特記事項

### 機能についての補足

#### 勤怠情報の作成について
勤怠情報を登録し忘れた場合を想定して、勤怠情報の登録機能を追加した。  
管理者のみ実行可能であり、スタッフ別の勤怠一覧から登録可能である。  

#### 申請について
申請は当日は実施できない仕様とした。当日の勤怠情報の「詳細」を  
クリックすると申請できない旨が表示される

#### 申請一覧（承認待ち／承認済み）の表示順について
ユーザIDが昇順、日付が昇順となって表示される。以下が例である。  
|名前|対象日時|
|----|----|
|A (ID: 1)|2024/12/1|
|B (ID: 2)|2024/12/1|
|C (ID: 3)|2024/12/4|
|A (ID: 1)|2024/12/5|
|D (ID: 5)|2024/12/7|
|B (ID: 3)|2024/12/9|

#### 打刻時間について
http://localhost/attendance にアクセスして表示される時間はサーバの  
時間である。ユーザのPCの時間ではない。

#### 勤怠一覧画面（一般ユーザ）の表示について
勤怠情報が一切存在しない月については「指定された月の勤怠データはありません」  
と表示される。現在の仕様ではブラウザ上から追加することは不可能である。  

また未来日付については「404 | NOT FOUND」が表示される。  

#### 勤怠一覧画面（管理者）
勤怠情報が一切存在しない日については「指定された日付の勤怠データはありません」  
と表示される。

また未来日付については「404 | NOT FOUND」が表示される。  

#### スタッフ別勤怠一覧画面（管理者）の表示について
勤怠情報が一切存在しない月については「指定された月の勤怠データはありません」  
と表示される。現在の仕様ではブラウザ上から追加することは不可能である

また未来日付については「404 | NOT FOUND」が表示される。  

#### 勤怠情報の閲覧制限について
他のユーザが勤怠障害画面を閲覧できないように制限をかけている。

#### メール確認機能
メールアドレス確認機能を搭載したため、ユーザ登録後、localhost:8025で  
mailhogにアクセスし、メールの確認を行う必要がある。確認するとプロフィ  
ール登録画面へ遷移する

### テストの実施について
attendance/srcにtest.shを作成している。artisan testコマンドを実行すると  
DBの不整合が発生し、テストが正常に完了しないことがある。その際、テスト  
実施には以下のコマンドを実行すること。

\$ docker-compose exec php bash  
\# art .test.sh  

### 基本設計書について
各種修正箇所を赤字で記載している。

## URL
http://localhost/
