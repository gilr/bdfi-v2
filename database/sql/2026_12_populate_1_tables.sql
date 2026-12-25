-- Suivi des données V2 (1/2) : création des tables "populate_items" (lignes de suivi) et "populate_comments" (échanges).
-- Équivalent de database/migrations/2026_12_25_100000_create_populate_tables.php (les deux doivent rester identiques).
-- À jouer une seule fois. Aucune table existante n'est modifiée.

CREATE TABLE `populate_items` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `collection_id` int unsigned DEFAULT NULL,
  `publisher_id` int unsigned DEFAULT NULL,
  `publisher_scope` varchar(16) DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT NULL,
  `global_status` varchar(16) DEFAULT NULL,
  `global_year` smallint unsigned DEFAULT NULL,
  `import_status` varchar(16) DEFAULT NULL,
  `control_status` varchar(16) DEFAULT NULL,
  `check_status` varchar(16) DEFAULT NULL,
  `publications_status` varchar(16) DEFAULT NULL,
  `price_status` varchar(16) DEFAULT NULL,
  `contents_status` varchar(16) DEFAULT NULL,
  `infos_status` varchar(16) DEFAULT NULL,
  `cover_scans_status` varchar(16) DEFAULT NULL,
  `cover_1000px_status` varchar(16) DEFAULT NULL,
  `cover_3d_status` varchar(16) DEFAULT NULL,
  `paratexts_status` varchar(16) DEFAULT NULL,
  `excel_files` text,
  `v1_files` text,
  `assigned_user_id` bigint unsigned DEFAULT NULL,
  `v1_status` varchar(16) DEFAULT NULL,
  `v1_year` smallint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `created_by` smallint unsigned DEFAULT NULL,
  `updated_by` smallint unsigned DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `populate_items_collection_id_unique` (`collection_id`),
  UNIQUE KEY `populate_items_publisher_id_unique` (`publisher_id`),
  KEY `populate_items_assigned_user_id_index` (`assigned_user_id`),
  CONSTRAINT `populate_items_collection_id_foreign` FOREIGN KEY (`collection_id`) REFERENCES `collections` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `populate_items_publisher_id_foreign` FOREIGN KEY (`publisher_id`) REFERENCES `publishers` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `populate_comments` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `populate_item_id` int unsigned NOT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `content` text NOT NULL,
  `is_settled` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `populate_comments_populate_item_id_foreign` (`populate_item_id`),
  CONSTRAINT `populate_comments_populate_item_id_foreign` FOREIGN KEY (`populate_item_id`) REFERENCES `populate_items` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
