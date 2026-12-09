TYPE=VIEW
query=select `g`.`grant_id` AS `grant_id`,`f`.`item_id` AS `found_id`,`f`.`item_name` AS `item_name`,`c`.`category_name` AS `category_name`,`l`.`area_name` AS `area_name`,`f`.`item_date` AS `item_date`,`u_rec`.`ewu_id` AS `receiver_id`,`u_rec`.`full_name` AS `receiver_name`,`u_rec`.`phone` AS `receiver_phone`,`u_find`.`ewu_id` AS `finder_id`,`u_find`.`full_name` AS `finder_name`,`g`.`granted_date` AS `granted_date` from (((((`ewu_lostfound_db`.`granted_records` `g` join `ewu_lostfound_db`.`items` `f` on(`g`.`found_item_id` = `f`.`item_id`)) join `ewu_lostfound_db`.`categories` `c` on(`f`.`category_id` = `c`.`category_id`)) join `ewu_lostfound_db`.`locations` `l` on(`f`.`location_id` = `l`.`location_id`)) join `ewu_lostfound_db`.`users` `u_rec` on(`g`.`receiver_student_id` = `u_rec`.`ewu_id`)) join `ewu_lostfound_db`.`users` `u_find` on(`g`.`finder_student_id` = `u_find`.`ewu_id`))
md5=85c52641606b794d80ed9e1aae44557a
updatable=1
algorithm=0
definer_user=root
definer_host=localhost
suid=2
with_check_option=0
timestamp=0001795444069234990
create-version=2
source=SELECT \n    g.grant_id,\n    f.item_id AS found_id,\n    f.item_name,\n    c.category_name,\n    l.area_name,\n    f.item_date,\n    u_rec.ewu_id AS receiver_id,\n    u_rec.full_name AS receiver_name,\n    u_rec.phone AS receiver_phone,\n    u_find.ewu_id AS finder_id,\n    u_find.full_name AS finder_name,\n    g.granted_date\nFROM Granted_Records g\nJOIN Items f ON g.found_item_id = f.item_id\nJOIN Categories c ON f.category_id = c.category_id\nJOIN Locations l ON f.location_id = l.location_id\nJOIN Users u_rec ON g.receiver_student_id = u_rec.ewu_id\nJOIN Users u_find ON g.finder_student_id = u_find.ewu_id
client_cs_name=utf8mb4
connection_cl_name=utf8mb4_unicode_ci
view_body_utf8=select `g`.`grant_id` AS `grant_id`,`f`.`item_id` AS `found_id`,`f`.`item_name` AS `item_name`,`c`.`category_name` AS `category_name`,`l`.`area_name` AS `area_name`,`f`.`item_date` AS `item_date`,`u_rec`.`ewu_id` AS `receiver_id`,`u_rec`.`full_name` AS `receiver_name`,`u_rec`.`phone` AS `receiver_phone`,`u_find`.`ewu_id` AS `finder_id`,`u_find`.`full_name` AS `finder_name`,`g`.`granted_date` AS `granted_date` from (((((`ewu_lostfound_db`.`granted_records` `g` join `ewu_lostfound_db`.`items` `f` on(`g`.`found_item_id` = `f`.`item_id`)) join `ewu_lostfound_db`.`categories` `c` on(`f`.`category_id` = `c`.`category_id`)) join `ewu_lostfound_db`.`locations` `l` on(`f`.`location_id` = `l`.`location_id`)) join `ewu_lostfound_db`.`users` `u_rec` on(`g`.`receiver_student_id` = `u_rec`.`ewu_id`)) join `ewu_lostfound_db`.`users` `u_find` on(`g`.`finder_student_id` = `u_find`.`ewu_id`))
mariadb-version=100432
