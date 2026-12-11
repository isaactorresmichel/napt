# Esquema de la base de datos legacy

Generado desde `napt-legacy/db/dumps/wordpress.napt-2026-12-08.sql`.

- **Tablas:** 93
- **Filas totales (solo tablas con INSERT):** 10,274
- **Convención:** `0` = tabla vacía o sin `INSERT` en el dump.
- **Nota (`wp_woocommerce_sessions`):** 967 filas. Un conteo anterior daba 300
  (probablemente tomado en A después de que WooCommerce purgara sesiones
  expiradas); el dump es la fuente y contiene 967. Por eso el total pasa de
  9,607 a 10,274.

| # | Tabla | Filas | Grupo |
|---:|---|---:|---|
| 1 | `wp_commentmeta` | 0 | Core / WordPress |
| 2 | `wp_comments` | 135 | Core / WordPress |
| 3 | `wp_crm_log` | 0 | WP-CRM / ZeroBS (plugin ausente) |
| 4 | `wp_crm_log_meta` | 0 | WP-CRM / ZeroBS (plugin ausente) |
| 5 | `wp_erp_ac_banks` | 2 | WP ERP (activo) |
| 6 | `wp_erp_ac_chart_classes` | 5 | WP ERP (activo) |
| 7 | `wp_erp_ac_chart_types` | 16 | WP ERP (activo) |
| 8 | `wp_erp_ac_journals` | 0 | WP ERP (activo) |
| 9 | `wp_erp_ac_ledger` | 62 | WP ERP (activo) |
| 10 | `wp_erp_ac_payments` | 0 | WP ERP (activo) |
| 11 | `wp_erp_ac_tax` | 0 | WP ERP (activo) |
| 12 | `wp_erp_ac_tax_items` | 0 | WP ERP (activo) |
| 13 | `wp_erp_ac_transaction_items` | 0 | WP ERP (activo) |
| 14 | `wp_erp_ac_transactions` | 0 | WP ERP (activo) |
| 15 | `wp_erp_audit_log` | 0 | WP ERP (activo) |
| 16 | `wp_erp_company_locations` | 0 | WP ERP (activo) |
| 17 | `wp_erp_crm_activities_task` | 0 | WP ERP (activo) |
| 18 | `wp_erp_crm_contact_group` | 0 | WP ERP (activo) |
| 19 | `wp_erp_crm_contact_subscriber` | 0 | WP ERP (activo) |
| 20 | `wp_erp_crm_customer_activities` | 0 | WP ERP (activo) |
| 21 | `wp_erp_crm_customer_companies` | 0 | WP ERP (activo) |
| 22 | `wp_erp_crm_save_email_replies` | 0 | WP ERP (activo) |
| 23 | `wp_erp_crm_save_search` | 0 | WP ERP (activo) |
| 24 | `wp_erp_hr_announcement` | 0 | WP ERP (activo) |
| 25 | `wp_erp_hr_dependents` | 0 | WP ERP (activo) |
| 26 | `wp_erp_hr_depts` | 0 | WP ERP (activo) |
| 27 | `wp_erp_hr_designations` | 0 | WP ERP (activo) |
| 28 | `wp_erp_hr_education` | 0 | WP ERP (activo) |
| 29 | `wp_erp_hr_employee_history` | 0 | WP ERP (activo) |
| 30 | `wp_erp_hr_employee_notes` | 0 | WP ERP (activo) |
| 31 | `wp_erp_hr_employee_performance` | 0 | WP ERP (activo) |
| 32 | `wp_erp_hr_employees` | 0 | WP ERP (activo) |
| 33 | `wp_erp_hr_holiday` | 0 | WP ERP (activo) |
| 34 | `wp_erp_hr_leave_entitlements` | 0 | WP ERP (activo) |
| 35 | `wp_erp_hr_leave_policies` | 0 | WP ERP (activo) |
| 36 | `wp_erp_hr_leave_requests` | 0 | WP ERP (activo) |
| 37 | `wp_erp_hr_leaves` | 0 | WP ERP (activo) |
| 38 | `wp_erp_hr_work_exp` | 0 | WP ERP (activo) |
| 39 | `wp_erp_people_type_relations` | 0 | WP ERP (activo) |
| 40 | `wp_erp_people_types` | 4 | WP ERP (activo) |
| 41 | `wp_erp_peoplemeta` | 0 | WP ERP (activo) |
| 42 | `wp_erp_peoples` | 0 | WP ERP (activo) |
| 43 | `wp_ewwwio_images` | 501 | EWWW Image Optimizer (inactivo) |
| 44 | `wp_layerslider` | 2 | LayerSlider (activo) |
| 45 | `wp_links` | 0 | Core / WordPress |
| 46 | `wp_masterslider_options` | 1 | MasterSlider (plugin ausente) |
| 47 | `wp_masterslider_sliders` | 1 | MasterSlider (plugin ausente) |
| 48 | `wp_nextend2_image_storage` | 4 | Nextend Smart Slider (plugin ausente) |
| 49 | `wp_nextend2_section_storage` | 10 | Nextend Smart Slider (plugin ausente) |
| 50 | `wp_nextend2_smartslider3_generators` | 0 | Nextend Smart Slider (plugin ausente) |
| 51 | `wp_nextend2_smartslider3_sliders` | 1 | Nextend Smart Slider (plugin ausente) |
| 52 | `wp_nextend2_smartslider3_sliders_xref` | 1 | Nextend Smart Slider (plugin ausente) |
| 53 | `wp_nextend2_smartslider3_slides` | 4 | Nextend Smart Slider (plugin ausente) |
| 54 | `wp_nf3_action_meta` | 176 | Ninja Forms (activo) |
| 55 | `wp_nf3_actions` | 8 | Ninja Forms (activo) |
| 56 | `wp_nf3_chunks` | 0 | Ninja Forms (activo) |
| 57 | `wp_nf3_field_meta` | 168 | Ninja Forms (activo) |
| 58 | `wp_nf3_fields` | 8 | Ninja Forms (activo) |
| 59 | `wp_nf3_form_meta` | 220 | Ninja Forms (activo) |
| 60 | `wp_nf3_forms` | 2 | Ninja Forms (activo) |
| 61 | `wp_nf3_object_meta` | 0 | Ninja Forms (activo) |
| 62 | `wp_nf3_objects` | 0 | Ninja Forms (activo) |
| 63 | `wp_nf3_relationships` | 0 | Ninja Forms (activo) |
| 64 | `wp_nf3_upgrades` | 2 | Ninja Forms (activo) |
| 65 | `wp_options` | 522 | Core / WordPress |
| 66 | `wp_postmeta` | 5,064 | Core / WordPress |
| 67 | `wp_posts` | 323 | Core / WordPress |
| 68 | `wp_term_relationships` | 284 | Core / WordPress |
| 69 | `wp_term_taxonomy` | 76 | Core / WordPress |
| 70 | `wp_termmeta` | 37 | Core / WordPress |
| 71 | `wp_terms` | 76 | Core / WordPress |
| 72 | `wp_ukuu_favorites` | 0 | UkuuPeople CRM (plugin ausente) |
| 73 | `wp_usermeta` | 437 | Core / WordPress |
| 74 | `wp_users` | 14 | Core / WordPress |
| 75 | `wp_wc_download_log` | 0 | WooCommerce |
| 76 | `wp_wc_product_meta_lookup` | 40 | WooCommerce |
| 77 | `wp_wc_webhooks` | 0 | WooCommerce |
| 78 | `wp_wcpdf_invoice_number` | 10 | WooCommerce PDF Invoices |
| 79 | `wp_woocommerce_api_keys` | 0 | WooCommerce |
| 80 | `wp_woocommerce_attribute_taxonomies` | 0 | WooCommerce |
| 81 | `wp_woocommerce_downloadable_product_permissions` | 0 | WooCommerce |
| 82 | `wp_woocommerce_log` | 0 | WooCommerce |
| 83 | `wp_woocommerce_order_itemmeta` | 957 | WooCommerce |
| 84 | `wp_woocommerce_order_items` | 133 | WooCommerce |
| 85 | `wp_woocommerce_payment_tokenmeta` | 0 | WooCommerce |
| 86 | `wp_woocommerce_payment_tokens` | 0 | WooCommerce |
| 87 | `wp_woocommerce_sessions` | 967 | WooCommerce |
| 88 | `wp_woocommerce_shipping_zone_locations` | 0 | WooCommerce |
| 89 | `wp_woocommerce_shipping_zone_methods` | 0 | WooCommerce |
| 90 | `wp_woocommerce_shipping_zones` | 0 | WooCommerce |
| 91 | `wp_woocommerce_tax_rate_locations` | 0 | WooCommerce |
| 92 | `wp_woocommerce_tax_rates` | 1 | WooCommerce |
| 93 | `wp_zbscrm_api_keys` | 0 | ZeroBS CRM (plugin ausente) |

## Tablas con más filas

| Tabla | Filas |
|---|---:|
| `wp_postmeta` | 5,064 |
| `wp_woocommerce_order_itemmeta` | 957 |
| `wp_options` | 522 |
| `wp_ewwwio_images` | 501 |
| `wp_usermeta` | 437 |
| `wp_posts` | 323 |
| `wp_woocommerce_sessions` | 967 |
| `wp_term_relationships` | 284 |
| `wp_nf3_form_meta` | 220 |
| `wp_nf3_action_meta` | 176 |
| `wp_nf3_field_meta` | 168 |
| `wp_comments` | 135 |
| `wp_woocommerce_order_items` | 133 |
| `wp_term_taxonomy` | 76 |
| `wp_terms` | 76 |
