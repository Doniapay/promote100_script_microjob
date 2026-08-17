

CREATE TABLE `doniapay_settings` (
  `id` int(11) NOT NULL,
  `app_key` varchar(255) DEFAULT NULL,
  `status` tinyint(1) DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `babypay_settings`
--

INSERT INTO `doniapay_settings` (`id`, `app_key`,`status`, `created_at`, `updated_at`) VALUES
(1, 'CMNB63uPIsa5I', 1, NULL, '2025-12-24 22:51:53');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `babypay_settings`
--
ALTER TABLE `doniapay_settings`
  ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `babypay_settings`
--
ALTER TABLE `doniapay_settings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
