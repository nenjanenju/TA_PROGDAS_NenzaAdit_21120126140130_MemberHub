-- MemberHub revisions: run this once in the existing `memberhub` database.
-- The existing created_at / transaction_date columns supply membership and
-- activity dates. This migration adds only the archive marker.

ALTER TABLE members
    ADD COLUMN archived_at DATETIME NULL;
