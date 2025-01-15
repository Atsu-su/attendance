#!/bin/bash
test_path="tests/Feature"

for test in $test_path/*Test.php
do
    php artisan test "$test"
done