# Project facts

<!-- Written by discover.php --write from the skill drupal-agents-setup. Do not edit by hand, run it again. The config was exported from the running site, so run it with `--config` again. -->

## Checklist

| # | Checked | Found |
|---|---|---|
| 1 | Project name | droptica/openintranet |
| 2 | Drupal, PHP and Drush version | Drupal ~11.5.0 (composer.lock is not in Git), PHP 8.5, Drush ^13 |
| 3 | Local environment | DDEV (intranet), project commands 4: phpcs, phpstan, phpunit, theme |
| 4 | Web root | web |
| 5 | Multisite | no |
| 6 | Exported config | not in the code |
| 7 | Languages | en |
| 8 | Install profile | openintranet (custom) |
| 9 | Custom modules | 12: openintranet_access, openintranet_ai_assistant, openintranet_core, openintranet_documents, openintranet_engagement, openintranet_forum, openintranet_forum_demo_content, openintranet_messenger, openintranet_notifications, openintranet_notifications_easy_email, openintranet_notifications_push_framework, openintranet_notifications_smsapi |
| 10 | Module prefix | openintranet_ |
| 11 | Default theme | openintranet_theme (custom, base theme bootstrap_barrio) |
| 12 | Custom themes | openintranet_theme |
| 13 | Theme templates | 81 |
| 14 | Theme suggestions | 1 |
| 15 | Preprocess functions in themes | 6 |
| 16 | Single Directory Components | openintranet_forum 9, openintranet_theme 3 |
| 17 | Content types | 6: article, book, event, knowledge_base_page, page, webform |
| 18 | Paragraph types | none |
| 19 | Media types | 5: audio, document, image, remote_video, video |
| 20 | Vocabularies | 3: department, office, tags |
| 21 | Block types | 4: banner_block, basic, links_block, quick_action |
| 22 | Custom entity types | 9: oi_group (content), oi_document (content), oi_folder (content), messenger_contact (content), notification_log (content), openintranet_notif_delivery (content), openintranet_notification (content), openintranet_notification_type (config), user_notification_settings (content) |
| 23 | Fields | 60 on 20 bundles |
| 24 | Roles | 11: administrator, anonymous, authenticated, content_editor, content_editor_basic_page, content_editor_event, content_editor_knowledge_base, content_editor_news_article, content_editor_oi_document, content_editor_webform, user_accounts_manager |
| 25 | Workflows | none |
| 26 | Commerce | none |
| 27 | JSON:API and GraphQL | none |
| 28 | AI modules | 5: ai (on), ai_agents (off, or its submodules only), ai_provider_amazeeio (off, or its submodules only), ai_provider_anthropic (off, or its submodules only), ai_provider_openai (on) |
| 29 | Search | 3: search_api (on), search_api_solr (off, or its submodules only), search (core, on) |
| 30 | Code that calls other systems | openintranet_notifications |
| 31 | Quality tools | 3: PHPCS, PHPStan, PHPUnit |
| 32 | Tests | 11: openintranet, openintranet_access, openintranet_ai_assistant, openintranet_core, openintranet_documents, openintranet_engagement, openintranet_forum, openintranet_notifications, openintranet_notifications_easy_email, openintranet_notifications_push_framework, openintranet_notifications_smsapi |
| 33 | Patches | 7: drupal/core, drupal/ckeditor_media_resize, drupal/custom_book_block, drupal/iconify_field, drupal/votingapi, drupal/views_aggregator, drupal/views_organization_chart |
| 34 | CI and deploy files | none |

## Local environment

- DDEV project: intranet
- DDEV type and PHP: drupal11, PHP 8.5
- Project DDEV commands: ddev phpcs (Run Drupal phpcs on custom code (optional path args)), ddev phpstan (Run Drupal phpstan (level 2) on custom code (optional path args)), ddev phpunit (Run PHPUnit for custom code against a dedicated MariaDB database), ddev theme
- Extra DDEV services: none

## Quality tools

- PHPCS: installed, config: phpcs.xml
- PHPStan: installed, config: phpstan.neon
- PHPUnit: ^11.5, config: none
- Playwright or Cypress config: none
- Composer scripts: none
- CI and deploy: none

## Config

- Sync path in default/settings.ddev.php: 'sites/default/files/sync'
- Exported config: not in the code. The config here was exported from the running site
- Default theme: openintranet_theme
- Admin theme: gin
- Content types (6): article, book, event, knowledge_base_page, page, webform
- Media types (5): audio, document, image, remote_video, video
- Vocabularies (3): department, office, tags
- Block types (4): banner_block, basic, links_block, quick_action
- Languages (1): en
- Roles (11): administrator, anonymous, authenticated, content_editor, content_editor_basic_page, content_editor_event, content_editor_knowledge_base, content_editor_news_article, content_editor_oi_document, content_editor_webform, user_accounts_manager
- Search indexes (2): db_index_content, db_index_users

## Fields

- block_content.banner_block: body (text_with_summary), field_background_media (entity_reference to media), field_banner_cta (link), field_banner_title (string)
- block_content.basic: body (text_with_summary)
- block_content.links_block: field_block_link (link)
- block_content.quick_action: field_quick_action (link), field_quick_action_icon (iconify_field_icon)
- comment.comment: comment_body (text_long)
- comment.comment_node_article: comment_body (text_long)
- comment.comment_node_page: comment_body (text_long)
- media.audio: field_media_audio_file (file to file)
- media.document: field_media_document (file to file)
- media.image: field_media_image (image to file)
- media.remote_video: field_media_oembed_video (string)
- media.video: field_media_video_file (file to file)
- node.article: body (text_with_summary), comment_node_article (comment), field_background_image (entity_reference to media), field_intro (string_long), field_mark_as_must_read (boolean), field_news_article_reaction (votingapi_reaction), field_notify_all_users_about_new (boolean), field_oi_document_ref (entity_reference to oi_document), field_tags (entity_reference to taxonomy_term)
- node.book: body (text_with_summary)
- node.event: body (text_with_summary), field_background_image (entity_reference to media), field_event_date (daterange), field_event_location (address), field_event_online (boolean), field_event_online_text (string), field_event_platform (string), field_hide_location (boolean), field_map_location (geofield)
- node.knowledge_base_page: body (text_with_summary), field_data_classification (list_string), field_oi_document_ref (entity_reference to oi_document), field_related_content (entity_reference to node), field_tags (entity_reference to taxonomy_term)
- node.page: body (text_with_summary), comment_node_page (comment), field_background_image (entity_reference to media), field_basic_page_reaction (votingapi_reaction), field_oi_document_ref (entity_reference to oi_document)
- node.webform: body (text_with_summary), field_webform_file_upload (file to file), webform (webform to webform)
- taxonomy_term.office: field_address (address)
- user.user: field_about (string_long), field_department (entity_reference to taxonomy_term), field_first_name (string), field_hide_in_directory (boolean), field_last_name (string), field_manager (entity_reference to user), field_name (string), field_office (entity_reference to taxonomy_term), field_phone (telephone), field_social_links (link), user_picture (image to file)

## Custom code

- web/profiles/openintranet: Open Intranet 1.9 profile. | core ^10 || ^11 | tests: Unit
- web/modules/openintranet_custom_modules/openintranet_core/modules/openintranet_access: Group-based access control for entities with hierarchical groups. | core ^10.3 || ^11 | tests: Kernel+Traits | THIS COPY IS NOT IN GIT. EDIT THE SOURCE IN starter-modules/openintranet_core/modules/openintranet_access
- web/modules/openintranet_custom_modules/openintranet_core/modules/openintranet_ai_assistant: Chat assistant that answers questions from the intranet content the user may already see. | core ^11.1 | tests: Kernel+Unit | THIS COPY IS NOT IN GIT. EDIT THE SOURCE IN starter-modules/openintranet_core/modules/openintranet_ai_assistant
- web/modules/openintranet_custom_modules/openintranet_core: Core module for Open Intranet: admin menu structure, shared Views integration and book structure import. | core ^11 | tests: Kernel+Unit | THIS COPY IS NOT IN GIT. EDIT THE SOURCE IN starter-modules/openintranet_core
- web/modules/openintranet_custom_modules/openintranet_core/modules/openintranet_documents: Hierarchical document management with folders | core ^10 || ^11 | tests: Functional | THIS COPY IS NOT IN GIT. EDIT THE SOURCE IN starter-modules/openintranet_core/modules/openintranet_documents
- web/modules/openintranet_custom_modules/openintranet_core/modules/openintranet_engagement: Tracks and analyzes user engagement using RFV (Recency, Frequency, Value) scoring model. Provides executive reports, user segmentation, and adoption metrics. | core ^10.3 || ^11 | tests: Functional | THIS COPY IS NOT IN GIT. EDIT THE SOURCE IN starter-modules/openintranet_core/modules/openintranet_engagement
- web/modules/openintranet_custom_modules/openintranet_core/modules/openintranet_forum: Modern forum/discussion board with social feed features, reactions, categories, and search. | core ^11.5 | tests: Browser+Functional+Kernel+Unit | 9 SDC | THIS COPY IS NOT IN GIT. EDIT THE SOURCE IN starter-modules/openintranet_core/modules/openintranet_forum
- web/modules/openintranet_custom_modules/openintranet_core/modules/openintranet_forum/modules/openintranet_forum_demo_content: Provides demo content (categories, tags, posts, replies, reactions) for the Open Intranet Forum module. Optional — enable when you want sample forum data. | core ^10.3 || ^11 | no PHPUnit tests | THIS COPY IS NOT IN GIT. EDIT THE SOURCE IN starter-modules/openintranet_core/modules/openintranet_forum/modules/openintranet_forum_demo_content
- web/modules/openintranet_custom_modules/openintranet_core/modules/openintranet_messenger: Multi-channel notification system for Drupal users and external contacts (deskless workers). Supports email, SMS, and extensible channel plugins. | core ^10.2 || ^11 | no PHPUnit tests | THIS COPY IS NOT IN GIT. EDIT THE SOURCE IN starter-modules/openintranet_core/modules/openintranet_messenger
- web/modules/openintranet_custom_modules/openintranet_core/modules/openintranet_notifications: ECA-orchestrated multi-channel notification framework (notifications, deliveries, channels, policies). | core ^11 | tests: Browser+Functional+FunctionalJavascript+Kernel+Unit | THIS COPY IS NOT IN GIT. EDIT THE SOURCE IN starter-modules/openintranet_core/modules/openintranet_notifications
- web/modules/openintranet_custom_modules/openintranet_core/modules/openintranet_notifications/modules/openintranet_notifications_easy_email: Adds an Easy Email notification channel that delivers via configured Easy Email templates. | core ^11 | tests: Kernel | THIS COPY IS NOT IN GIT. EDIT THE SOURCE IN starter-modules/openintranet_core/modules/openintranet_notifications/modules/openintranet_notifications_easy_email
- web/modules/openintranet_custom_modules/openintranet_core/modules/openintranet_notifications/modules/openintranet_notifications_push_framework: Adds a push notification channel that delegates to Push Framework | core ^11 | tests: Kernel | THIS COPY IS NOT IN GIT. EDIT THE SOURCE IN starter-modules/openintranet_core/modules/openintranet_notifications/modules/openintranet_notifications_push_framework
- web/modules/openintranet_custom_modules/openintranet_core/modules/openintranet_notifications/modules/openintranet_notifications_smsapi: Adds an SMS notification channel backed by the SMSAPI integration. | core ^11 | tests: Kernel | THIS COPY IS NOT IN GIT. EDIT THE SOURCE IN starter-modules/openintranet_core/modules/openintranet_notifications/modules/openintranet_notifications_smsapi
- web/themes/custom/openintranet_theme: SASS starter kit for a Bootstrap Barrio SubTheme. | core ^10 || ^11 | no PHPUnit tests | 3 SDC | npm scripts: test | THIS COPY IS NOT IN GIT. EDIT THE SOURCE IN starter-theme/openintranet_theme

## Custom code in detail

- openintranet: hooks: form_install_configure_form_alter, install_tasks, install_tasks_alter | update hooks: post_update_fix_must_read_report_relationship, post_update_remove_dashboard_admin_alias
- openintranet_access: entity types: oi_group (content) | hooks: entity_access, entity_predelete, install, node_access_records, node_grants, oi_group_insert, oi_group_predelete, schema, uninstall, user_predelete | plugins: OiAccessEntity: NodeAccessPlugin, OiAccessEntity: OiDocumentAccessPlugin, OiAccessEntity: OiFolderAccessPlugin | routes: /admin/openintranet/access/settings, /admin/openintranet/oi-groups/{oi_group}/members, /documents/document/{oi_document}/access, /documents/folder/{oi_folder}/access, /node/{node}/openintranet-access, /user/{user}/openintranet-access | permissions: administer oi_group, administer openintranet access, bypass openintranet access, manage group members, manage oi groups, set entity access, view oi groups
- openintranet_ai_assistant: plugins: ConfigAction: SetAssistantRoles, ConfigAction: SetupAssistantProvider, tool Tool Document: FindDocuments, tool Tool Menu: FindPage, tool Tool Node: ListEvents, tool Tool Node: ListNews, tool Tool Node: LoadContent, tool Tool Node: SearchContent, tool Tool User: FindPeople | routes: /admin/config/ai/openintranet-assistant | permissions: administer openintranet assistant, use openintranet assistant
- openintranet_core: hooks: entity_base_field_info_alter, entity_field_access, entity_view_alter, language_fallback_candidates_entity_view_alter, menu_links_discovered_alter, node_view_alter, views_data_alter | event subscribers: DirectoryTermRedirectSubscriber, RecentlyReadSubscriber | CLI commands: openintranet_core:import-book-structure | routes: /admin/openintranet | preprocess: preprocess_html, preprocess_page
- openintranet_documents: entity types: oi_document (content), oi_folder (content) | hooks: help, install, theme, uninstall, user_cancel, user_predelete | plugins: DocumentSource: BoxCom, DocumentSource: Dropbox, DocumentSource: GoogleDrive, DocumentSource: LocalFile, DocumentSource: OneDrive, EntityReferenceSelection: OiDocumentSelection, EntityReferenceSelection: OiFolderSelection, EntityReferenceSelection: ViewableEntitySelection | routes: /admin/openintranet/documents/settings, /documents, /documents/add, /documents/add-modal/{source_type}, /documents/document/{oi_document}, /documents/document/{oi_document}/delete, /documents/document/{oi_document}/download, /documents/document/{oi_document}/edit, /documents/document/{oi_document}/edit-modal, /documents/folder/add, /documents/folder/add-modal, /documents/folder/{folder}/add-document, /documents/folder/{folder}/add-document-modal/{source_type}, /documents/folder/{oi_folder}, /documents/folder/{oi_folder}/delete, /documents/folder/{oi_folder}/edit, /documents/folder/{oi_folder}/edit-modal, /documents/folder/{parent}/add-subfolder, /documents/folder/{parent}/add-subfolder-modal, /documents/search | permissions: administer oi_document, administer oi_folder, create oi_document, create oi_folder, delete oi_document, delete oi_document revision, delete oi_folder, download oi_document, edit oi_document, edit oi_folder, revert oi_document revision, view oi_document, view oi_document revision, view oi_folder
- openintranet_engagement: hooks: cron, entity_delete, entity_insert, entity_update, file_download, help, install, modules_installed, schema, theme, uninstall, user_cancel, user_login, user_logout, user_view | event subscribers: EntityViewSubscriber | CLI commands: engagement:aggregate, engagement:cleanup, engagement:export, engagement:recalculate, engagement:segments, engagement:summary, engagement:top | routes: /admin/openintranet/engagement, /admin/openintranet/engagement/chart-data/{type}, /admin/openintranet/engagement/content, /admin/openintranet/engagement/contributors, /admin/openintranet/engagement/departments, /admin/openintranet/engagement/executive, /admin/openintranet/engagement/export, /admin/openintranet/engagement/export/download/{type}, /admin/openintranet/engagement/patterns, /admin/openintranet/engagement/settings, /admin/openintranet/engagement/settings/entity-types, /admin/openintranet/engagement/users, /admin/openintranet/engagement/users/{user} | permissions: administer openintranet engagement, export engagement data, view engagement dashboard, view engagement scores, view own engagement score
- openintranet_forum: hooks: comment_insert, element_info_alter, entity_delete, entity_update, form_comment_forum_reply_form_alter, form_node_forum_post_edit_form_alter, form_node_forum_post_form_alter, form_views_exposed_form_alter, install, mail, module_preinstall, node_insert, node_presave, node_view, theme, views_pre_render, views_pre_view, views_query_alter, vote_insert | plugins: Block: ForumActivityFeedBlock, Block: ForumAddPostBlock, Block: ForumBrowserFiltersBlock, Block: ForumCategoriesBlock, Block: ForumMoreFromCategoryBlock, Block: ForumPopularCategoriesBlock, Field FieldFormatter: ForumGalleryFormatter | routes: /admin/openintranet/forum/settings, /forum/category, /forum/comment/{comment}/delete, /forum/comment/{comment}/vote, /forum/feed, /forum/post/{node}/share | update hooks: update_110001, update_110002, update_110003, update_110004, update_110005, update_110006, update_110007, update_110008, update_110009, update_110010 | preprocess: preprocess_comment, preprocess_field, preprocess_node, preprocess_page, preprocess_views_view
- openintranet_messenger: entity types: messenger_contact (content), notification_log (content) | hooks: entity_operation_alter, mail | plugins: NotificationChannel: EmailChannel, NotificationChannel: SmsChannel, QueueWorker: NotificationQueueWorker | routes: /admin/openintranet/messenger, /admin/openintranet/messenger/contacts/import, /admin/openintranet/messenger/contacts/settings, /admin/openintranet/messenger/log, /admin/openintranet/messenger/send, /admin/openintranet/messenger/settings | permissions: administer messenger, manage messenger contacts, send messenger notifications, view messenger contacts, view messenger log
- openintranet_notifications: entity types: openintranet_notif_delivery (content), openintranet_notification (content), openintranet_notification_type (config), user_notification_settings (content) | hooks: cron, install, mail, theme | plugins: Action: Cancel, Action: CreateAndEnqueue, Action: CreateNotification, Action: EnqueueDelivery, Action: MarkSeenRead, Action: ResolveRecipients, Action: SendNow, Block: NotificationBellBlock, ECA Condition: BelowRateLimit, ECA Condition: NotRecentlySent, ECA Condition: UserChannelEnabled, ECA Event: NotificationEvent, ECA Event: NotificationEventDeriver, NotificationChannel: EmailCoreChannel, NotificationChannel: InboxChannel, NotificationChannel: LogOnlyChannel, NotificationChannel: NullChannel, NotificationChannel: WebhookChannel, NotificationDeliveryPolicy: DigestOnlyPolicy, NotificationDeliveryPolicy: FirstAvailableChannelPolicy, NotificationDeliveryPolicy: SilentAuditOnlyPolicy, NotificationDeliveryPolicy: UrgentEscalationPolicy, NotificationDeliveryPolicy: UserPreferencesPolicy, NotificationRecipientResolver: EntityAuthor, NotificationRecipientResolver: EntityFieldUsers, NotificationRecipientResolver: ExplicitUsersFromToken, NotificationRecipientResolver: RoleUsers, NotificationRecipientResolver: ViewResultUsers, NotificationTemplateRenderer: JsonPayload, NotificationTemplateRenderer: RenderArray, NotificationTemplateRenderer: TokenText, NotificationTemplateRenderer: Twig, QueueWorker: NotificationDeliveryWorker | CLI commands: openintranet_notifications:purge, openintranet_notifications:retry-failed | routes: /admin/openintranet/notifications/channels, /admin/openintranet/notifications/deliveries/bulk, /admin/openintranet/notifications/settings, /admin/openintranet/notifications/test, /notifications, /notifications/{openintranet_notification}, /user/{user}/notifications | permissions: administer notification channels, administer notification types, administer own notification preferences, notify all active users, retry notification deliveries, view notification logs | HTTP client in: src/Plugin/NotificationChannel/WebhookChannel.php | update hooks: update_110001, update_110002
- openintranet_notifications_easy_email: plugins: NotificationChannel: EasyEmailChannel
- openintranet_notifications_push_framework: plugins: NotificationChannel: PushChannel
- openintranet_notifications_smsapi: plugins: NotificationChannel: SmsSmsApiChannel
- openintranet_theme: hooks: form_alter, form_system_theme_settings_alter, form_user_login_form_alter, views_pre_render
- Note: a hook function that a contrib module defines can be missing here. Hooks in attributes are complete

## Themes

- openintranet_theme: default theme | base theme bootstrap_barrio | templates: templates/block (18), templates/calendar (2), templates/content-edit (1), templates/content (8), templates/dataset (1), templates/field-group (1), templates/field (9), templates/flag (3), templates/form (5), templates/includes (1), templates/layout (4), templates/navigation (8), templates (1), templates/reaction (1), templates/user (4), templates/views (14) | libraries: calendar-multiday-resize, global-styling, search-book, search-results | SDC: account-panel, event-item, events-nav-tabs | suggestions: theme_suggestions_views_view_alter | preprocess: preprocess_block, preprocess_node, preprocess_page, preprocess_page_title, preprocess_user, preprocess_views_view

## Contrib

- Direct requirements (95): address, ai, ai_agents, ai_provider_amazeeio, ai_provider_anthropic, ai_provider_openai, alpine_js, anonymous_redirect, auto_entitylabel, autologout, automatic_updates, autosave_form, backup_migrate, better_exposed_filters, block_visibility_groups, book, bootstrap_sass, bpmn_io, calendar_view, ckeditor5_allowed_html, ckeditor_iframe, ckeditor_media_resize, coffee, config_perms, cshs, ctools, custom_book_block, dashboard, datetimehideseconds, default_content, diff, disable_html5_validation, dropdown_language, dynamic_entity_reference, easy_breadcrumb, easy_email, eca, entity, entity_clone, field_group, field_states, flag, flexible_permissions, focal_point, frontend_editing, fullcalendar_view, gin, gin_toolbar, gtm, iconify_field, imagemagick, imce, inline_entity_form, layout_builder_styles, layout_custom_section_classes, leaflet, libraries, linkit, masquerade, noreqnewpass, openid_connect, other_view_filter, page_manager, pathauto, pathologic, prepopulate, private_files_download_permission, project_browser, push_framework, queue_ui, recently_read, recipe_tracker, redirect, role_delegation, search_api, search_api_solr, simple_sitemap, smart_trim, smsapi, statistics, theme_switcher, token, tool, tour, twig_tweak, twigsuggest, userprotect, views_aggregator, views_conditional, views_kanban, views_organization_chart, views_send, votingapi, votingapi_reaction, webform
- Patched packages: drupal/core, drupal/ckeditor_media_resize, drupal/custom_book_block, drupal/iconify_field, drupal/votingapi, drupal/views_aggregator, drupal/views_organization_chart
