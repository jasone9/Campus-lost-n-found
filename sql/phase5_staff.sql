-- Phase 5 database objects for the staff side.
-- Run once on Artemis:  mariadb campuslostnfound < sql/phase5_staff.sql
-- Safe to run again: every object uses CREATE OR REPLACE.

-- Items held and total items at each drop-off location.
-- Used by the staff dashboard and the Locations page.
CREATE OR REPLACE VIEW location_summary_view AS
SELECT l.LocationID, l.Building, l.RoomOrArea,
       COUNT(i.ItemID) AS TotalItems,
       COALESCE(SUM(i.Status = 'found'), 0) AS ItemsHeld,
       COALESCE(SUM(i.Status = 'claimed'), 0) AS AwaitingPickup
FROM Location l
LEFT JOIN Item i ON i.LocationID = l.LocationID
GROUP BY l.LocationID, l.Building, l.RoomOrArea;

DELIMITER //

-- Approves or denies a pending claim in one transaction.
-- Approving also marks the item as claimed and denies the other pending claims on it.
CREATE OR REPLACE PROCEDURE review_claim(
    IN p_claim_id INT,
    IN p_staff_id INT,
    IN p_decision VARCHAR(10)
)
BEGIN
    DECLARE v_item_id INT DEFAULT NULL;
    DECLARE v_claimant INT DEFAULT NULL;
    DECLARE v_claim_status VARCHAR(10) DEFAULT NULL;
    DECLARE v_item_status VARCHAR(10) DEFAULT NULL;
    DECLARE v_role VARCHAR(10) DEFAULT NULL;

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    IF p_decision IS NULL OR p_decision NOT IN ('approved', 'denied') THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Decision must be approved or denied.';
    END IF;

    START TRANSACTION;

    SELECT Role INTO v_role FROM `User` WHERE UserID = p_staff_id;
    IF v_role IS NULL OR v_role <> 'staff' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Only staff can review claims.';
    END IF;

    SELECT ItemID INTO v_item_id FROM Claim WHERE ClaimID = p_claim_id;
    IF v_item_id IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Claim not found.';
    END IF;

    -- Lock the item first, as the regular-user claim form does.
    SELECT Status INTO v_item_status FROM Item WHERE ItemID = v_item_id FOR UPDATE;
    SELECT UserID, Status INTO v_claimant, v_claim_status
    FROM Claim WHERE ClaimID = p_claim_id AND ItemID = v_item_id FOR UPDATE;
    IF v_claim_status IS NULL OR v_claim_status <> 'pending' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'This claim has already been reviewed.';
    END IF;
    IF v_claimant = p_staff_id THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'You cannot review your own claim.';
    END IF;

    IF p_decision = 'approved' AND (v_item_status IS NULL OR v_item_status <> 'found') THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Only items with status found can be approved.';
    END IF;
    IF p_decision = 'approved' AND EXISTS (
        SELECT 1 FROM Claim WHERE ItemID = v_item_id
          AND UserID = p_staff_id AND Status = 'pending'
    ) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Another staff member must review this item because you have a pending claim.';
    END IF;

    UPDATE Claim
    SET Status = p_decision, VerifiedBy = p_staff_id, VerifiedDate = CURDATE()
    WHERE ClaimID = p_claim_id;

    IF p_decision = 'approved' THEN
        -- Fires trg_item_after_update, which logs the change in ItemHistory.
        UPDATE Item SET Status = 'claimed' WHERE ItemID = v_item_id;

        UPDATE Claim
        SET Status = 'denied', VerifiedBy = p_staff_id, VerifiedDate = CURDATE()
        WHERE ItemID = v_item_id AND Status = 'pending';
    END IF;

    COMMIT;
END//

-- Business rules that a CHECK constraint cannot enforce because they need other rows:
-- only staff can verify a claim, and an item can have only one approved claim.
CREATE OR REPLACE TRIGGER trg_claim_before_update
BEFORE UPDATE ON Claim
FOR EACH ROW
BEGIN
    IF NEW.VerifiedBy IS NOT NULL
       AND (SELECT Role FROM `User` WHERE UserID = NEW.VerifiedBy) <> 'staff' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Only staff can verify claims.';
    END IF;

    IF NEW.Status = 'approved' AND OLD.Status <> 'approved'
       AND EXISTS (SELECT 1 FROM Claim
                   WHERE ItemID = NEW.ItemID AND Status = 'approved'
                     AND ClaimID <> NEW.ClaimID) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'This item already has an approved claim.';
    END IF;
END//

DELIMITER ;
