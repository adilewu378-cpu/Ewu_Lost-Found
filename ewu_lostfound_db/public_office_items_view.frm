TYPE=VIEW
query=select `i`.`item_id` AS `item_id`,`i`.`item_name` AS `item_name`,`c`.`category_name` AS `category_name`,`i`.`category_id` AS `category_id`,`l`.`area_name` AS `area_name`,`i`.`location_id` AS `location_id`,`i`.`item_date` AS `item_date`,`i`.`status` AS `status`,`i`.`student_id` AS `finder_id` from ((`ewu_lostfound_db`.`items` `i` join `ewu_lostfound_db`.`categories` `c` on(`i`.`category_id` = `c`.`category_id`)) join `ewu_lostfound_db`.`locations` `l` on(`i`.`location_id` = `l`.`location_id`)) where `i`.`report_type` = \'Found\' and `i`.`status` = \'In_Office\'
md5=6fd4f41635a109d17d8269df1e4ff737
updatable=1
algorithm=0
definer_user=root
definer_host=localhost
suid=2
with_check_option=0
timestamp=0001795444056025122
create-version=2
source=SELECT \n    i.item_id,\n    i.item_name,\n    c.category_name,\n    i.category_id,\n    l.area_name,\n    i.location_id,\n    i.item_date,\n    i.status,\n    i.student_id AS finder_id\nFROM Items i\nJOIN Categories c ON i.category_id = c.category_id\nJOIN Locations l ON i.location_id = l.location_id\nWHERE i.report_type = \'Found\' AND i.status = \'In_Office\'
client_cs_name=utf8mb4
connection_cl_name=utf8mb4_unicode_ci
view_body_utf8=select `i`.`item_id` AS `item_id`,`i`.`item_name` AS `item_name`,`c`.`category_name` AS `category_name`,`i`.`category_id` AS `category_id`,`l`.`area_name` AS `area_name`,`i`.`location_id` AS `location_id`,`i`.`item_date` AS `item_date`,`i`.`status` AS `status`,`i`.`student_id` AS `finder_id` from ((`ewu_lostfound_db`.`items` `i` join `ewu_lostfound_db`.`categories` `c` on(`i`.`category_id` = `c`.`category_id`)) join `ewu_lostfound_db`.`locations` `l` on(`i`.`location_id` = `l`.`location_id`)) where `i`.`report_type` = \'Found\' and `i`.`status` = \'In_Office\'
mariadb-version=100432
