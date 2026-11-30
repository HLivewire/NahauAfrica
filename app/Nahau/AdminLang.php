<?php

namespace App\Nahau;

/** Admin panel language: Kiswahili is the source text, English is applied on output (one phrase list for views, JSON and JS). */
class AdminLang
{
    public const DICT = [
        // audit activity
        'Kila kinachofanyika kwenye mfumo: nani, nini, lini, na kutoka wapi. Rekodi hizi haziwezi kubadilishwa wala kufutwa.' => 'Everything that happens in the system: who, what, when and from where. These records cannot be edited or deleted.',
        'Pakua CSV' => 'Download CSV', 'Matukio leo' => 'Events today', 'Walioingia (saa 24)' => 'Logins (24h)', 'Kuingia kulikoshindwa (saa 24)' => 'Failed logins (24h)', 'Watumiaji hai (saa 24)' => 'Active users (24h)',
        'Tafuta maelezo, mtumiaji au IP…' => 'Search description, user or IP…', 'Vitendo vyote' => 'All actions', 'Aina zote' => 'All types', 'Watumiaji wote' => 'All users', 'Futa vichujio' => 'Clear filters',
        'Hakuna matukio.' => 'No events.', 'Shughuli zitaonekana hapa kadri watumiaji wanavyotumia mfumo.' => 'Activity will appear here as people use the system.',
        'Wakati' => 'When', 'Mtumiaji' => 'User', 'Kitendo' => 'Action', 'Maelezo' => 'Details', 'Angalia' => 'View', 'Kilichoguswa' => 'Affected item', 'Ombi' => 'Request', 'Kifaa' => 'Device', 'Mabadiliko' => 'Changes', 'Sehemu' => 'Field', 'Kabla' => 'Before', 'Baada' => 'After', 'Mgeni' => 'Guest', 'Msomaji' => 'Reader',
        'Ameingia' => 'Logged in', 'Ametoka' => 'Logged out', 'Kuingia kumeshindwa' => 'Login failed', 'Ameongeza' => 'Created', 'Amebadilisha' => 'Updated', 'Amefuta' => 'Deleted', 'Amebadilisha nenosiri' => 'Changed password', 'Amebadilisha role' => 'Changed role',
        'Ameingia kwenye mfumo' => 'Logged in', 'Ametoka kwenye mfumo' => 'Logged out', 'Kuingia kumeshindwa:' => 'Login failed:', 'Role ya' => 'Role of',
        // reader area (/account)
        'Rudi kwenye site' => 'Back to site',
        'Nyumbani' => 'Home',
        'Maktaba yangu' => 'My library',
        'Soma baadaye' => 'Read later',
        'Nilichosoma' => 'What I read',
        'Wafuatwa' => 'Following',
        'Uandishi' => 'Writing',
        'Akaunti' => 'Account',
        'Taarifa' => 'Notifications',
        'Wasifu' => 'Profile',
        'Tafuta ukurasa...' => 'Search a page...',
        'Weka zote zimesomwa' => 'Mark all as read',
        'Arifa zote' => 'All notifications',
        'Tuma hadithi' => 'Submit a story',
        'Kazi na fursa' => 'Jobs and opportunities',
        'Soma hadithi' => 'Read stories',
        'Msomaji' => 'Reader',
        'Hadithi zangu' => 'My stories',
        'Habari,' => 'Hello,',
        'Hapa ndipo unapoona ulichosoma, ulichohifadhi na hali ya hadithi ulizotuma.' => 'Here you see what you read, what you saved and the status of the stories you sent.',
        'Soma kitu kipya' => 'Read something new',
        'Hadithi mpya wiki hii' => 'New stories this week',
        'Za kusoma baadaye' => 'To read later',
        'Arifa mpya' => 'New notifications',
        'Hadithi zangu zinazopitiwa' => 'My stories under review',
        'Shughuli yangu ya kusoma' => 'My reading activity',
        'Hadithi ulizofungua ukiwa umeingia, kwa siku' => 'Stories you opened while signed in, per day',
        'Siku 7' => '7 days',
        'Siku 30' => '30 days',
        'Siku 90' => '90 days',
        'Bado hujasoma chochote kwenye kipindi hiki. Fungua hadithi ukiwa umeingia, nazo zitaonekana hapa.' => 'You have not read anything in this period yet. Open a story while signed in and it will show here.',
        'Hadithi nilizosoma' => 'Stories I read',
        'Jumla, siku 7 zilizopita kwa chati' => 'Total; the chart shows the last 7 days',
        'Mwezi huu' => 'This month',
        'Lengo la mwezi' => 'Monthly goal',
        'Lengo lako:' => 'Your goal:',
        'hadithi kwa mwezi' => 'stories per month',
        'Badilisha kwenye Wasifu.' => 'Change it in Profile.',
        'Umesoma' => 'Read',
        'Zilizobaki' => 'Remaining',
        'Ulichohifadhi' => 'What you saved',
        'Hadithi nilizotuma' => 'Stories I sent',
        'Zilizokubaliwa dhidi ya jumla' => 'Accepted vs total',
        'Zilizokubaliwa' => 'Accepted',
        'Jumla' => 'Total',
        'Nilichosoma hivi karibuni' => 'Recently read',
        'Hadithi 5 za mwisho' => 'Last 5 stories',
        'Zote' => 'All',
        'Historia yako itaonekana ukianza kusoma ukiwa umeingia.' => 'Your history will show once you start reading while signed in.',
        'Kichwa cha hadithi' => 'Story title',
        'Lugha' => 'Language',
        'Lini' => 'When',
        'Soma tena' => 'Read again',
        'Arifa za hivi karibuni' => 'Recent notifications',
        'Hadithi mpya, African Heroes, hali ya hadithi yako, kazi na fursa' => 'New stories, African Heroes, your story status, jobs and opportunities',
        'Kurasa zilizofunguliwa' => 'Pages opened',
        'Hadithi tofauti' => 'Different stories',
        'Hadithi ulizopenda.' => 'Stories you liked.',
        'Bado hujapenda hadithi yoyote. Bonyeza moyo kwenye hadithi ili kuiweka hapa.' => 'You have not liked any story yet. Tap the heart on a story to keep it here.',
        'Soma' => 'Read',
        'Ondoa' => 'Remove',
        'Orodha yako ya kusoma, tofauti na favourites.' => 'Your reading list, separate from favourites.',
        'Orodha yako ni tupu. Bonyeza "Soma baadaye" kwenye kitabu ili kuiongeza.' => 'Your list is empty. Tap "Read later" on a book to add it.',
        'Historia ya hadithi ulizofungua, mpya kwanza.' => 'The stories you opened, newest first.',
        'Waandishi unaowafuata. Wakichapisha mapya, utaona kwenye Arifa.' => 'Authors you follow. When they publish something new, you will see it in Notifications.',
        'Mwandishi wa Nahau Africa' => 'Nahau Africa author',
        'Unafuata ✓' => 'Following ✓',
        'Fuata' => 'Follow',
        'Bado hakuna waandishi.' => 'There are no authors yet.',
        'Hadithi ulizotuma na hali ya kila moja.' => 'The stories you sent and the status of each.',
        'Tuma hadithi mpya' => 'Submit a new story',
        'Imetumwa' => 'Sent',
        'Inapitiwa' => 'Under review',
        'Marekebisho' => 'Revisions',
        'Imekubaliwa' => 'Accepted',
        'Haijakubaliwa' => 'Not accepted',
        'Maelezo ya mhariri:' => 'Editor notes:',
        'Tuma toleo jipya' => 'Send a new version',
        'Bado hujatuma hadithi. Bonyeza "Tuma hadithi" ili uanze. Hadithi unazotuma kwa barua pepe ile ile ya akaunti yako zinaonekana hapa.' => 'You have not sent a story yet. Tap "Submit a story" to start. Stories sent with the same email as your account show here.',
        'Hakuna arifa bado. Hadithi mpya, kazi na fursa zitaonekana hapa.' => 'No notifications yet. New stories, jobs and opportunities will show here.',
        'African Hero mpya' => 'New African Hero',
        'Hadithi yako' => 'Your story',
        'Kazi mpya' => 'New job',
        'Tumepokea hadithi yako' => 'We received your story',
        'Wahariri wataipitia hivi karibuni.' => 'Our editors will review it soon.',
        'Hadithi yako inapitiwa' => 'Your story is under review',
        'Wahariri wanaisoma sasa.' => 'Our editors are reading it now.',
        'Hadithi yako inahitaji marekebisho' => 'Your story needs revisions',
        'Angalia maelezo ya mhariri na uitume tena.' => 'Read the editor notes and send it again.',
        'Hadithi yako imekubaliwa' => 'Your story was accepted',
        'Itachapishwa hivi karibuni. Hongera!' => 'It will be published soon. Congratulations!',
        'Hadithi yako haijakubaliwa' => 'Your story was not accepted',
        'Asante kwa kuandika. Unaweza kutuma nyingine.' => 'Thank you for writing. You can send another.',
        'Hadithi yako imebadilika' => 'Your story changed',
        'Imetoka hivi punde kwenye' => 'Just published in',
        'Hadithi mpya ya African Heroes imechapishwa.' => 'A new African Heroes story was published.',
        'inafungwa' => 'closes',
        'Maelezo yako, lengo la kusoma na nenosiri.' => 'Your details, reading goal and password.',
        'Jina la kwanza' => 'First name',
        'Jina la mwisho' => 'Last name',
        'Barua pepe' => 'Email',
        'Simu' => 'Phone',
        'Lugha ya kusoma' => 'Reading language',
        'Lengo: hadithi kwa mwezi' => 'Goal: stories per month',
        'Hifadhi' => 'Save',
        'Nenosiri la sasa' => 'Current password',
        'Nenosiri jipya' => 'New password',
        'Rudia nenosiri jipya' => 'Repeat new password',
        'Wasifu umehifadhiwa.' => 'Profile saved.',
        'Nenosiri limebadilishwa.' => 'Password changed.',
        'Nenosiri la sasa si sahihi.' => 'The current password is not correct.',
        'Umetoka kwa usalama. Karibu tena!' => 'You have been signed out safely. Welcome back!',
        'Msaada' => 'Help',
        // shell
        'Fungua menyu' => 'Open menu', 'Menyu kuu' => 'Main menu', 'Punguza sidebar' => 'Collapse sidebar',
        'Tafuta ukurasa au kazi…' => 'Search a page or task…', 'Tafuta' => 'Search', 'Badilisha mwonekano (giza au mwanga)' => 'Switch light or dark mode',
        'Badilisha lugha' => 'Change language', 'Arifa' => 'Notifications', 'Hakuna arifa mpya' => 'No new notifications', 'Fungua Inbox' => 'Open Inbox',
        'Njia za mkato' => 'Shortcuts', 'Hadithi mpya' => 'New story', 'Fursa mpya' => 'New opportunity', 'Mwandishi' => 'Author',
        'Alika mtumiaji' => 'Invite user', 'Nenosiri' => 'Password',         'Chagua Hero au Book; sehemu zinazohusika zitatokea. Muda ni siku 4 au zaidi; siku 2 kabla ya kuisha utapata arifa.' => 'Choose Hero or Book and the matching fields appear. Keep it at least 4 days; you get an alert 2 days before it ends.',
        'Preview na uamuzi' => 'Preview and decide', 'Hero mpya haionekani hadi uikague (Preview) kisha uiwashe kwenye jedwali.' => 'A new hero stays hidden until you preview it and switch it on in the table.',
        'Andika hadithi kwenye kisanduku, au pakia PDF. Baada ya kuhifadhi, bofya Preview kuona jinsi itakavyoonekana, kisha iwashe (Active) kwenye jedwali.' => 'Write the story in the box, or upload a PDF. After saving, click Preview to see how it will look, then switch it on (Active) in the table.',
        'Faili la sasa' => 'Current file', 'PDF imepakiwa' => 'PDF uploaded', 'Chagua jipya ili kulibadilisha.' => 'Choose a new one to replace it.',
        'Rudi kwenye orodha' => 'Back to the list', 'Muhtasari' => 'Summary', 'Fungua PDF' => 'Open PDF', 'Pakua faili (Word)' => 'Download file (Word)', 'Imechapishwa kama hero' => 'Published as hero',
        'Ujumbe kwa mwandishi (hiari)' => 'Message to the author (optional)', 'Mfano: Asante, hadithi yako imepokelewa' => 'Example: Thank you, we received your story',
        'Kataa (Reject)' => 'Reject', 'Chapisha kama Hero (Publish)' => 'Publish as Hero',
        'hero huyu anaonekana kwa wasomaji' => 'this hero is visible to readers', 'hero huyu bado hajaonekana kwa wasomaji' => 'this hero is not yet visible to readers',
        'Rudi kwenye Hero profiles' => 'Back to Hero profiles', 'Zima (Inactive)' => 'Switch off (Inactive)', 'Washa (Active)' => 'Switch on (Active)',
        'Rudi kwenye Hadithi zangu' => 'Back to My stories', 'Tazama kwenye site' => 'View on site', 'Ulichotuma' => 'What you sent', 'Angalia ulichotuma' => 'Preview what you sent',
        'Hongera! Hadithi yako imekubaliwa na sasa inaonekana kwenye site.' => 'Congratulations! Your story was accepted and is now live on the site.', 'Hongera! Hadithi yako imekubaliwa.' => 'Congratulations! Your story was accepted.',
        'Samahani, hadithi hii haijakubaliwa kwa sasa. Unaweza kutuma nyingine wakati wowote.' => 'Sorry, this story was not accepted this time. You can send another at any time.',
        'Pakua faili ulilotuma' => 'Download the file you sent',
        'Slide imeisha' => 'Slide expired', 'Slide inaisha karibu' => 'Slide ending soon', 'Ongeza siku' => 'Add days', 'Ondoa' => 'Remove', 'Siku 4' => '4 days', 'Siku 7' => '7 days', 'Siku 14' => '14 days', 'Siku 30' => '30 days', 'Carousel ya Home' => 'Home carousel', 'Hero profiles' => 'Hero profiles',
        'Tazama site' => 'View site', 'Tembelea site' => 'Visit site', 'Badilisha mwonekano' => 'Switch theme', 'Akaunti yangu' => 'My account',
        'Wasifu wangu' => 'My profile', 'Majukumu' => 'Duties', 'Maoni ya wasomaji' => 'Reader reviews', 'Usalama na nenosiri' => 'Security and password', 'Alika Administrator mwingine' => 'Invite another Administrator',
        'Toka' => 'Sign out', 'Tafadhali badilisha nenosiri lako la mwanzo sasa hivi.' => 'Please change your first password now.',
        'Badilisha nenosiri' => 'Change password', 'Kwa usalama, weka nenosiri jipya kabla ya kuendelea.' => 'For your safety, set a new password before continuing.',
        // nav
        'Hadithi zote' => 'All stories', 'Maelezo ya hadithi' => 'Story details', 'Ujumbe' => 'Messages', 'Maombi ya fursa' => 'Opportunity requests',
        'Submissions za hadithi' => 'Story submissions', 'Pages za sera' => 'Policy pages', 'Users na Roles' => 'Users and Roles', 'Hadithi' => 'Stories',
        // dashboard
        'Habari,' => 'Hello,', 'karibu' => 'welcome', 'Hali ya NahauAfrica leo. Namba zote ni halisi kutoka kwenye site.' => 'How NahauAfrica is doing today. All numbers are real, taken from the site.',
        'Hadithi zilizochapishwa kwa mwezi' => 'Stories published per month', 'Hadithi zilizochapishwa' => 'Published stories', 'Mpya kwenye Inbox' => 'New in Inbox',
        'Fursa zilizo wazi' => 'Open opportunities', 'Miezi 6 iliyopita (kwa tarehe ya hadithi)' => 'Last 6 months (by story date)',
        'Wasomaji (views)' => 'Readers (views)', 'Jumla ya hadithi zote' => 'Total across all stories', 'kutoka kwenye hesabu ya site' => 'from the site counter',
        'Waliothibitisha barua pepe' => 'Email confirmed', 'Waandishi waliosajiliwa' => 'Registered authors', 'Fursa zinazosubiri uhakiki' => 'Opportunities awaiting verification',
        'Hazijathibitishwa bado' => 'Not verified yet', 'zinahitaji kazi' => 'need attention', 'Lugha za hadithi' => 'Story languages', 'Kila hadithi ina lugha moja' => 'Each story has one language',
        'Kipindi' => 'Period', 'Siku 7 zilizopita' => 'Last 7 days', 'Siku 30 zilizopita' => 'Last 30 days', 'Siku 90 zilizopita' => 'Last 90 days', 'Mwaka 1 uliopita' => 'Last year',
        'Wasomaji' => 'Readers', 'Kurasa zilizosomwa na wasomaji wa kipekee, kwa siku' => 'Page reads and unique readers, per day', 'Kurasa zilizosomwa' => 'Page reads', 'Wasomaji wa kipekee' => 'Unique readers',
        'Takwimu za wasomaji zinaanza kuhesabiwa sasa; zitaonekana wasomaji wakifungua hadithi.' => 'Reader stats start counting now; they appear as readers open stories.',
        'Hadithi zilizochapishwa' => 'Published stories', 'Kwenye kipindi ulichochagua' => 'In the selected period', 'Wasomaji wapya' => 'New readers', 'Wasomaji wa kipekee kwenye kipindi' => 'Unique readers in the period',
        'Hadithi kwa lugha' => 'Stories by language', 'Kiswahili dhidi ya English' => 'Kiswahili vs English', 'Maombi ya fursa' => 'Opportunity requests', 'Fursa zilizo wazi dhidi ya zilizofungwa' => 'Open vs closed opportunities',
        'Zilizo wazi' => 'Open', 'Zilizofungwa' => 'Closed', 'Zilizochapishwa na draft, mpya kwanza' => 'Published and draft, newest first', 'Dhibiti' => 'Manage', 'Hali' => 'Status', 'Imechapishwa' => 'Published', 'Fungua' => 'Open',
        'Hakuna hadithi bado.' => 'No stories yet.', 'hadi' => 'to', 'kati ya' => 'of', 'Wasomaji kwa nchi' => 'Readers by country', 'Wasomaji wa kipekee kwa nchi, kwenye kipindi' => 'Unique readers by country, in the period',
        'Nchi zitaonekana baada ya wasomaji kufungua hadithi (zinatambuliwa na mtandao wa Cloudflare wa Laravel Cloud).' => 'Countries appear once readers open stories (detected by the Cloudflare network of Laravel Cloud).',
        'Nyingine' => 'Other', 'Bado hakuna kusoma kulikorekodiwa.' => 'No reads recorded yet.', 'Hadithi kwa mwezi' => 'Stories per month', 'Kiswahili na English zilizochapishwa' => 'Published Kiswahili and English stories',
        'Wasomaji wanaorudi' => 'Returning readers', 'Asilimia ya wasomaji wa kila mwezi: waliorudi dhidi ya wapya' => 'Share of each month\'s readers: returning vs new', 'Wanaorudi' => 'Returning', 'Wapya' => 'New',
        'Hadithi zinazosomwa zaidi' => 'Most read stories', 'Kwa idadi ya views' => 'By number of views', 'Bado hakuna views. Zitaonekana wasomaji wakianza kusoma.' => 'No views yet. They will appear once readers start reading.',
        'Submissions mpya' => 'New submissions', 'Hadithi zilizotumwa na wasomaji zinazosubiri kupitiwa' => 'Stories sent by readers waiting for review', 'Zote' => 'All',
        'Hakuna submission mpya. Zikija, zitaonekana hapa.' => 'No new submissions. They will show up here.', 'Kichwa' => 'Title', 'Lugha' => 'Language', 'Tarehe' => 'Date', 'jumla' => 'total',
        // lists / forms
        'kipengee' => 'item', 'vipengee' => 'items', 'Chuja orodha…' => 'Filter list…', 'Chuja' => 'Filter', 'Ongeza' => 'Add', 'Bado hakuna kitu hapa.' => 'Nothing here yet.',
        'Bofya' => 'Click', 'kuanza.' => 'to start.', 'Vitu vitaonekana hapa vikifika kutoka kwenye site.' => 'Items will appear here when they arrive from the site.',
        'Inatoka…' => 'Signing out…', 'Hariri' => 'Edit', 'Fungua' => 'Open', 'Futa' => 'Delete', 'Ndiyo' => 'Yes', 'Hapana' => 'No', 'Funga' => 'Close', 'Hifadhi' => 'Save', 'Mpya' => 'New',
        'Hadithi:' => 'Story:', 'Tengeneza fursa kutoka kwa hii' => 'Create listing from this', 'Ripoti za tangazo hili:' => 'Reports on this advert:',
        'Fursa haichapishwi hadi' => 'An opportunity is not published until', 'zijazwe.' => 'are filled in.', 'limehifadhiwa privately' => 'stored privately',
        // users
        'Watu wanaoweza kuingia admin, na wanachoweza kufanya.' => 'People who can sign in to admin, and what they can do.', 'Mtumiaji' => 'User', 'Hali' => 'Status',
        'Amezimwa' => 'Disabled', 'Anasubiri kubadilisha nenosiri' => 'Waiting to change password', 'Yuko hai' => 'Active', 'Ruhusa za kila role' => 'Permissions per role', 'Kazi' => 'Task',
        'Hadithi na Series' => 'Stories and Series', 'Heroes, Opportunities, Pages, Team' => 'Heroes, Opportunities, Pages, Team', 'Inbox (submissions)' => 'Inbox (submissions)',
        'Ujumbe na maombi ya fursa' => 'Messages and opportunity requests', 'Jina la kwanza' => 'First name', 'Jina la mwisho' => 'Last name', 'Barua pepe' => 'Email', 'Simu' => 'Phone',
        'Akaunti iko hai (anaweza kuingia)' => 'Account is active (can sign in)', 'Tengeneza akaunti' => 'Create account', 'Badilisha role:' => 'Change role:',
        'Administrator ndiye pekee anayeweza kuongeza watumiaji na kuwapa role. Administrator wa mwisho hawezi kushushwa wala kufutwa.' => 'Only an Administrator can add users and give them roles. The last Administrator cannot be demoted or deleted.',
        'Mtumiaji mpya atapewa nenosiri la muda atakalolazimika kulibadilisha.' => 'The new user gets a temporary password that must be changed on first sign-in.',
        'Nenosiri la sasa' => 'Current password', 'Nenosiri jipya' => 'New password', 'Thibitisha nenosiri jipya' => 'Confirm new password', 'Angalau herufi 10, na namba moja' => 'At least 10 characters, with one number',
        'Hifadhi nenosiri' => 'Save password',
        // messages (controllers)
        'Imehifadhiwa' => 'Saved', 'Imefutwa' => 'Deleted', 'Mtumiaji ameongezwa' => 'User added', 'Role imebadilishwa' => 'Role changed', 'Mtumiaji ameondolewa' => 'User removed',
        'Wasifu umehifadhiwa' => 'Profile saved', 'Nenosiri limebadilishwa' => 'Password changed', 'Tumia nenosiri jipya utakapoingia tena.' => 'Use the new password next time you sign in.',
        'Nenosiri la sasa si sahihi.' => 'The current password is wrong.', 'Nenosiri jipya liwe na angalau herufi 10.' => 'The new password must have at least 10 characters.',
        'Weka angalau namba moja.' => 'Add at least one number.', 'Manenosiri mapya hayafanani.' => 'The new passwords do not match.', 'Nenosiri jipya lazima litofautiane na la sasa.' => 'The new password must differ from the current one.',
        'Nenosiri la muda:' => 'Temporary password:', 'atalazimika kulibadilisha akiingia.' => 'he or she must change it when signing in.', 'Mipango ya barua pepe bado haijawashwa, mpe mwenyewe.' => 'Email is not switched on yet, give it to them yourself.',
        'Administrator wa mwisho hawezi kushushwa wala kuzimwa.' => 'The last Administrator cannot be demoted or disabled.', 'Huwezi kujishusha mwenyewe. Mwombe Administrator mwingine.' => 'You cannot demote yourself. Ask another Administrator.',
        'Huwezi kujifuta mwenyewe.' => 'You cannot delete yourself.', 'Administrator wa mwisho hawezi kufutwa.' => 'The last Administrator cannot be deleted.',
        'Amezimwa (ana hadithi, kwa hiyo hajafutwa kabisa)' => 'Disabled (has stories, so not fully deleted)', 'Fursa haiwezi kuchapishwa hadi "Verified by" na "Verified on" zijazwe.' => 'An opportunity cannot be published until "Verified by" and "Verified on" are filled in.',
        // stories
        'hadithi' => 'stories', 'Hadithi mpya' => 'New story', 'Hariri hadithi' => 'Edit story', 'Hakuna hadithi bado.' => 'No stories yet.', 'Tafuta kichwa…' => 'Search title…',
        'Sehemu zote' => 'All sections', 'Lugha zote' => 'All languages', 'Hali zote' => 'All statuses', 'Sehemu' => 'Section', 'Maelezo' => 'Details', 'Maandishi' => 'Text', 'Zaidi' => 'More',
        'Lugha ya hadithi' => 'Story language', 'Lebo hii inaonekana kwa msomaji' => 'This label is shown to the reader', 'Aina ya maudhui' => 'Content type', 'Picha ya jalada' => 'Cover image',
        'Ukubwa unaopendekezwa 1600×900, si zaidi ya 4MB' => 'Recommended size 1600×900, not more than 4MB', 'Draft tu. Mhariri ndiye anachapisha.' => 'Draft only. The editor publishes.',
        'Muhtasari (mstari mmoja hadi miwili)' => 'Summary (one or two lines)', 'Maandishi ya hadithi' => 'Story text', 'Muda wa kusoma:' => 'Reading time:', 'dakika' => 'min',
        '(unahesabiwa kutoka maneno). Unaweza kutumia HTML rahisi kama' => '(counted from the words). You can use simple HTML such as',
        'Sura namba' => 'Chapter number', 'Tafsiri ya hadithi nyingine (si lazima)' => 'Translation of another story (optional)', 'Maelezo ya Google (meta description)' => 'Google description (meta description)',
        'Alt text ya picha' => 'Image alt text', 'Maelezo ya picha' => 'Image caption', 'Mpiga picha / chanzo' => 'Photographer / source', 'Imedhaminiwa na' => 'Sponsored by',
        'Masahihisho (mstari mmoja: tarehe | maelezo)' => 'Corrections (one per line: date | note)', 'Featured kwenye Home (hadithi moja tu)' => 'Featured on Home (one story only)',
        'Ridhaa ya mwandishi imehifadhiwa (siri)' => 'Author consent on file (private)', 'Hadithi imehifadhiwa' => 'Story saved', 'Hadithi imeongezwa' => 'Story added', 'Hadithi imefutwa' => 'Story deleted',
        'Mwandishi' => 'Author', 'Tafuta kichwa' => 'Search title', 'Hadithi zote' => 'All stories',
        // JS
        'Inapakia…' => 'Loading…', 'Imeshindwa kufungua' => 'Could not open', 'Huna ruhusa ya kufanya hivi.' => 'You do not have permission to do this.', 'Jaribu tena.' => 'Try again.',
        'Kitendo hiki hakirudishwi.' => 'This cannot be undone.', 'Ndiyo, futa' => 'Yes, delete', 'Ghairi' => 'Cancel', 'Haikufanikiwa' => 'It did not work', 'Kuna kosa kwenye fomu' => 'There is a mistake in the form',
        'Angalia sehemu zilizoonyeshwa.' => 'Check the highlighted fields.', 'Hakuna kilichopatikana' => 'Nothing found', 'Nenda' => 'Go', 'kipengee hiki' => 'this item', 'Futa "' => 'Delete "',
    ];

    public static function current(?\Illuminate\Http\Request $r = null): string
    {
        return ($r ?: request())->cookie('nh_lang') === 'sw' ? 'sw' : 'en';
    }

    public static function translate(string $text): string
    {
        static $re = null;
        if ($re === null) {
            $keys = array_keys(self::DICT);
            usort($keys, fn ($a, $b) => strlen($b) <=> strlen($a));
            $re = '/(?<![\p{L}])('.implode('|', array_map(fn ($k) => preg_quote($k, '/'), $keys)).')(?![\p{L}])/u';
        }

        // Stash <textarea> contents so form bodies in Swahili aren't mangled by global UI translation
        $stashed = [];
        $text = preg_replace_callback('/<textarea\b[^>]*>(.*?)<\/textarea>/is', function ($m) use (&$stashed) {
            $key = '___NAHAU_STASH_'.count($stashed).'___';
            $stashed[$key] = $m[0];
            return $key;
        }, $text) ?? $text;

        $res = preg_replace_callback($re, fn ($m) => self::DICT[$m[1]] ?? $m[1], $text) ?? $text;

        if (! empty($stashed)) {
            $res = strtr($res, $stashed);
        }

        return $res;
    }
}
