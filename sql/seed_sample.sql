-- AI DECLARATION (CS442 Task 1.4)
-- File: sql/seed_sample.sql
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
-- Starter catalogue data. Review names, prices and stock with AFRI General Trading's real catalogue.
SET NAMES utf8mb4;
INSERT IGNORE INTO categories (id,name,slug,icon) VALUES
 (1,'Televisions','televisions','tv'),(2,'Refrigerators','refrigerators','fridge'),
 (3,'Air Conditioners','air-conditioners','wind'),(4,'Laptops','laptops','laptop'),
 (5,'Printers','printers','printer'),(6,'Accessories','accessories','plug');
INSERT IGNORE INTO brands (id,name,slug) VALUES (1,'LG','lg'),(2,'HP','hp'),(3,'Generic','generic');

INSERT IGNORE INTO products (id,category_id,brand_id,name,slug,sku,short_desc,description,price_cents,stock,warranty_months,installation_available,status) VALUES
 (1,1,1,'LG 55" 4K Smart TV','lg-55-4k-smart-tv','DEMO-TV-55','55-inch 4K UHD smart television.','Sample product. Replace with real product details.',52000,8,12,1,'active'),
 (2,1,1,'LG 43" Smart TV','lg-43-smart-tv','DEMO-TV-43','43-inch Full HD smart television.','Sample product. Replace with real product details.',34000,12,12,1,'active'),
 (3,6,3,'HDMI Cable 2m','hdmi-cable-2m','DEMO-HDMI-2','High-speed HDMI cable, 2 metres.','Sample accessory.',900,60,3,0,'active'),
 (4,6,3,'TV Wall Bracket 32-65"','tv-wall-bracket','DEMO-BRKT','Tilting wall bracket for 32 to 65 inch TVs.','Sample accessory.',2500,25,6,1,'active'),
 (5,2,1,'LG Double-Door Refrigerator 260L','lg-fridge-260l','DEMO-FRG-260','260-litre double-door refrigerator.','Sample product.',48000,5,24,1,'active'),
 (6,3,1,'LG Split Air Conditioner 1.5HP','lg-split-ac-15hp','DEMO-AC-15','1.5HP inverter split air conditioner.','Sample product.',45000,6,24,1,'active'),
 (7,4,2,'HP 15 Laptop 8GB/256GB','hp-15-laptop','DEMO-LAP-15','15.6-inch everyday laptop, 8GB RAM, 256GB SSD.','Sample product.',42000,10,12,0,'active'),
 (8,6,3,'Laptop Bag 15.6"','laptop-bag-156','DEMO-BAG-156','Padded laptop bag fitting up to 15.6 inch.','Sample accessory.',1800,30,3,0,'active'),
 (9,5,2,'HP LaserJet Mono Printer','hp-laserjet-mono','DEMO-PRN-LJ','Compact monochrome laser printer.','Sample product.',16000,7,12,0,'active'),
 (10,5,2,'HP Black Toner Cartridge','hp-black-toner','DEMO-TNR-BK','Original black toner for the HP LaserJet Mono.','Sample accessory.',4500,20,0,0,'active');

INSERT IGNORE INTO product_specs (product_id,spec_key,spec_value,sort_order) VALUES
 (1,'Screen size','55 inch',1),(1,'Resolution','4K UHD',2),(1,'Smart TV','Yes',3),(1,'HDMI ports','3',4),
 (2,'Screen size','43 inch',1),(2,'Resolution','Full HD',2),(2,'Smart TV','Yes',3),(2,'HDMI ports','2',4),
 (5,'Capacity','260 L',1),(5,'Type','Double door',2),
 (6,'Capacity','1.5 HP',1),(6,'Type','Inverter split',2),
 (7,'Screen size','15.6 inch',1),(7,'RAM','8 GB',2),(7,'Storage','256 GB SSD',3),
 (9,'Print type','Monochrome laser',1),(9,'Connectivity','USB, Wi-Fi',2);

INSERT IGNORE INTO product_compat (product_id,accessory_id) VALUES
 (1,3),(1,4),(2,3),(2,4),(7,8),(9,10);
