-- AI DECLARATION (CS442 Task 1.4)
-- File: sql/migrations/20261212_account_activation.sql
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
-- Account activation ("one door" sign-up): new customer accounts start as 'pending' and can only sign in
-- after opening the activation link sent to their email address.
ALTER TABLE users MODIFY status ENUM('pending','active','disabled') NOT NULL DEFAULT 'active';
CREATE TABLE IF NOT EXISTS email_verifications (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  token_hash CHAR(64) NOT NULL UNIQUE,          -- SHA-256 of the emailed token; the raw token is never stored
  expires_at DATETIME NOT NULL,
  used_at DATETIME NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX (user_id),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
