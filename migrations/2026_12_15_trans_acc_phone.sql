-- Customer / vendor phone number.
-- Saved from the account form (Clients, Vendors, Chart of Accounts) and used to pre-fill
-- the WhatsApp number on the A4 invoice (print_inv_a4) and the WhatsApp share link (share_inv_wa).
ALTER TABLE `trans_acc`
  ADD COLUMN `trans_acc_phone` varchar(30) NOT NULL DEFAULT '' AFTER `trans_acc_address`;
