TYPE=TRIGGERS
triggers='CREATE DEFINER=`root`@`localhost` TRIGGER after_item_status_update\nAFTER UPDATE ON Items\nFOR EACH ROW\nBEGIN\n  IF OLD.status <> NEW.status THEN\n    INSERT INTO Item_Status_Audit (item_id, old_status, new_status)\n    VALUES (OLD.item_id, OLD.status, NEW.status);\n  END IF;\nEND' 'CREATE DEFINER=`root`@`localhost` TRIGGER after_item_delete\nAFTER DELETE ON Items\nFOR EACH ROW\nBEGIN\n  INSERT INTO Item_Delete_Audit (item_id, report_type, student_id, item_name, last_status)\n  VALUES (OLD.item_id, OLD.report_type, OLD.student_id, OLD.item_name, OLD.status);\nEND'
sql_modes=1098907648 1098907648
definers='root@localhost' 'root@localhost'
client_cs_names='utf8mb4' 'utf8mb4'
connection_cl_names='utf8mb4_unicode_ci' 'utf8mb4_unicode_ci'
db_cl_names='utf8mb4_general_ci' 'utf8mb4_general_ci'
created=1796652998125313 1796652998130838
