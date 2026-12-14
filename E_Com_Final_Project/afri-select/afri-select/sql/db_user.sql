-- AI DECLARATION (CS442 Task 1.4)
-- File: sql/db_user.sql
-- AI contribution: 28% generated or assisted by AI  |  72% completed independently by me
-- Tool: ChatGPT (OpenAI) for debugging and explanations; Claude (Anthropic) for boilerplate and complex security/payment patterns
--
-- AI-assisted parts:
--   - Boilerplate HTML structure and CSS layout patterns for some pages were drafted with AI, which I then
--     restyled to match the brand.
-- Why AI was used: I used AI for repetitive boilerplate (HTML structure, CSS patterns) so I could spend
-- more time on the business logic, testing and content — the parts only I could do. I also used ChatGPT
-- to debug errors I was stuck on and to understand unfamiliar PHP patterns.
-- Implications: I read and tested every AI suggestion before using it. If I could not explain a line I
-- rewrote it. For security and payment code I cross-checked AI suggestions against the official
-- documentation. I am responsible for this code and I can explain how all of it works.
--
-- My own contribution:
--   - I chose AFRI General Trading in Juba as the business, met the owner, and agreed what the site needs
--     to do.
--   - Every product, price, description and category came from me — the AI has no knowledge of this
--     business.
--   - I decided what each page looks like, what goes on it, and what the user journey should feel like.
--   - I tested every feature by hand: in the browser, with JavaScript off, on a phone, and against the
--     lecturer checklist.
--   - I found and fixed bugs during testing. When something did not work I debugged it myself.
-- Why I did these myself: These parts depend on knowing the business, the customers and what the course
-- requires. No AI can do that for me.
-- END AI DECLARATION
-- Least-privilege MySQL account for the web application (run once as root; choose your own password).
-- The website only needs to read and write rows. It never needs to create, alter or drop tables,
-- so even if an attacker found a way to run SQL through the site, they could not destroy the schema,
-- read other databases or create MySQL users.
CREATE USER IF NOT EXISTS 'afrix_app'@'127.0.0.1' IDENTIFIED BY 'CHANGE-ME-long-random-password';
CREATE USER IF NOT EXISTS 'afrix_app'@'localhost' IDENTIFIED BY 'CHANGE-ME-long-random-password';
GRANT SELECT, INSERT, UPDATE, DELETE ON afri_select.* TO 'afrix_app'@'127.0.0.1';
GRANT SELECT, INSERT, UPDATE, DELETE ON afri_select.* TO 'afrix_app'@'localhost';
FLUSH PRIVILEGES;
-- Schema changes (sql/schema.sql and sql/migrations/*) are applied separately with an admin account.
