-- Article News Portal Database Schema
-- Run this in your MySQL (port 3308) to set up the database

CREATE DATABASE IF NOT EXISTS `article` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `article`;

-- Table: admins
CREATE TABLE IF NOT EXISTS `admins` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(100) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: categories
CREATE TABLE IF NOT EXISTS `categories` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `slug` VARCHAR(100) NOT NULL UNIQUE,
  `description` TEXT,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: articles
CREATE TABLE IF NOT EXISTS `articles` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `title` VARCHAR(255) NOT NULL,
  `slug` VARCHAR(255) NOT NULL UNIQUE,
  `content` TEXT NOT NULL,
  `excerpt` VARCHAR(500),
  `featured_image` VARCHAR(255),
  `category_id` INT(11) NOT NULL,
  `author_id` INT(11) NOT NULL,
  `views` INT(11) DEFAULT 0,
  `status` ENUM('draft','published') DEFAULT 'published',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_category` (`category_id`),
  KEY `idx_author` (`author_id`),
  KEY `idx_status` (`status`),
  KEY `idx_slug` (`slug`),
  FOREIGN KEY (`category_id`) REFERENCES `categories`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`author_id`) REFERENCES `admins`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert default admin
INSERT INTO `admins` (`name`, `email`, `password`) VALUES
('Admin User', 'admin@article.com', 'admin123');

-- Insert sample categories
INSERT INTO `categories` (`name`, `slug`, `description`) VALUES
('Technology', 'technology', 'Latest news and updates from the world of technology'),
('Business', 'business', 'Business news, market analysis, and financial insights'),
('Politics', 'politics', 'Political news and analysis from around the globe'),
('Sports', 'sports', 'Sports news, scores, and highlights'),
('Entertainment', 'entertainment', 'Celebrity news, movies, music, and pop culture'),
('Science', 'science', 'Scientific discoveries and research updates'),
('Health', 'health', 'Health tips, medical news, and wellness advice'),
('World', 'world', 'International news and global events');

-- Insert sample articles
INSERT INTO `articles` (`title`, `slug`, `content`, `excerpt`, `category_id`, `author_id`, `views`, `status`) VALUES
('Artificial Intelligence Transforms Healthcare Industry', 'artificial-intelligence-transforms-healthcare-industry', 
'<p>The healthcare industry is experiencing a revolutionary transformation driven by artificial intelligence and machine learning technologies. From diagnostic imaging to personalized treatment plans, AI is reshaping how medical professionals deliver care.</p><p>Recent studies show that AI-powered diagnostic tools can detect certain conditions with accuracy rates exceeding 95%, often surpassing human specialists. This breakthrough is particularly significant in radiology, pathology, and dermatology.</p><h2>Key Applications</h2><p>Machine learning algorithms are now being deployed across various medical specialties. In oncology, AI systems analyze genetic markers to recommend targeted therapies. In cardiology, predictive models assess patient risk factors to prevent heart disease.</p><blockquote>AI is not replacing doctors; it is empowering them to make better, faster decisions that save lives.</blockquote><p>The integration of AI into electronic health records is streamlining administrative tasks, allowing physicians to spend more time with patients. Natural language processing tools automatically extract relevant information from clinical notes, reducing documentation burden.</p><h2>Challenges and Ethics</h2><p>Despite the promise, implementing AI in healthcare faces challenges including data privacy concerns, algorithmic bias, and the need for regulatory frameworks. Healthcare institutions must balance innovation with patient safety and ethical considerations.</p><p>As AI technology continues to evolve, collaboration between technologists, clinicians, and policymakers will be essential to realize its full potential while maintaining the human touch that is central to quality care.</p>',
'AI and machine learning are revolutionizing healthcare delivery, from diagnostics to personalized treatment, with accuracy rates exceeding human specialists in certain fields.',
1, 1, 1247, 'published'),

('Global Markets Rally on Economic Recovery Signs', 'global-markets-rally-on-economic-recovery-signs',
'<p>Stock markets around the world surged today as investors reacted positively to fresh economic data suggesting a robust recovery from recent downturns. Major indices in the United States, Europe, and Asia all posted significant gains.</p><p>The S&P 500 climbed 2.3%, while the Dow Jones Industrial Average added 380 points. In Europe, the FTSE 100 and DAX both rose more than 1.5%. Asian markets had set the tone earlier with strong performances in Tokyo and Hong Kong.</p><h2>Economic Indicators</h2><p>The rally was fueled by better-than-expected employment figures and consumer spending data. Unemployment rates in major economies declined, while retail sales showed continued strength despite inflation concerns.</p><p>Central bank officials have indicated that monetary policy will remain supportive of growth, though they continue to monitor inflation closely. The Federal Reserve reiterated its commitment to data-dependent decision-making.</p><h2>Sector Performance</h2><p>Technology stocks led the advance, with semiconductor manufacturers and software companies posting particularly strong gains. Energy stocks also rallied on rising oil prices, while financial institutions benefited from expectations of higher interest rates.</p><p>Analysts caution that while the outlook is improving, geopolitical tensions and supply chain disruptions remain potential headwinds for sustained growth.</p>',
'Major stock indices worldwide posted significant gains as economic data points to continued recovery, with technology and energy sectors leading the advance.',
2, 1, 892, 'published'),

-- Update article views with random numbers for more realistic demo data
UPDATE `articles` SET `views` = FLOOR(500 + RAND() * 2000);