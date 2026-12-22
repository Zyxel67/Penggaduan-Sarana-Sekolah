ALTER TABLE `inputaspirasi`
  ADD COLUMN `LastStaffReadFeedbackID` int(11) NOT NULL DEFAULT 0 AFTER `TanggalLaporan`;

UPDATE `inputaspirasi` ia
LEFT JOIN (
  SELECT `IDPelaporan`,
         MAX(CASE WHEN `IDA` = 1 THEN `IDFeedback` ELSE 0 END) AS `LastStudentFeedbackID`,
         MAX(CASE WHEN `IDA` = 0 THEN `IDFeedback` ELSE 0 END) AS `LastStaffFeedbackID`
  FROM `aspirasi`
  GROUP BY `IDPelaporan`
) feedback_status ON feedback_status.`IDPelaporan` = ia.`IDPelaporan`
SET ia.`LastStaffReadFeedbackID` = CASE
  WHEN feedback_status.`LastStaffFeedbackID` > feedback_status.`LastStudentFeedbackID`
  THEN feedback_status.`LastStudentFeedbackID`
  ELSE 0
END;
