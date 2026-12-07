-- Phase 5 login procedure. Does not change existing tables or accounts.
DELIMITER //
CREATE OR REPLACE PROCEDURE login_user(
    IN p_email VARCHAR(100),
    IN p_password VARCHAR(1024)
)
BEGIN
    SELECT UserID, Role
    FROM `User`
    WHERE Email = p_email AND Password = SHA2(p_password, 256);
END//
DELIMITER ;
