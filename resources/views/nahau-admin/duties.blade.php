@php
  $en = \App\Nahau\AdminLang::current() === 'en';
  $role = \App\Nahau\Panel::letter();
  $D = [
   'A' => [
     'sw' => ['Msimamizi mkuu wa NahauAfrica', 'Unasimamia tovuti nzima: watumiaji, majukumu, maudhui na usalama.', ['Kualika na kusimamia timu (Editor, Section editor, Translator, Contributor)','Kuchapisha, kuhariri au kuondoa hadithi na habari zote','Kusimamia Home carousel (slaidi 4 pekee zinaonekana), Hero profiles na Opportunities','Kupitia maoni na ratings za wasomaji, kuficha au kufuta yasiyofaa','Kufuatilia Audit log, ujumbe wa Inbox na usalama wa akaunti']],
     'en' => ['NahauAfrica Administrator', 'You run the whole site: users, roles, content and security.', ['Invite and manage the team (Editor, Section editor, Translator, Contributor)','Publish, edit or remove any story or news item','Manage the Home carousel (only 4 slides show), Hero profiles and Opportunities','Review reader comments and ratings; hide or delete anything inappropriate','Watch the Audit log, Inbox messages and account security']]],
   'E' => [
     'sw' => ['Mhariri Mkuu (Editor-in-Chief)', 'Unaamua ubora na mwelekeo wa maudhui yote yanayochapishwa.', ['Kupitia na kuidhinisha hadithi kabla ya kuchapishwa','Kuhariri na kurekebisha maudhui ya sehemu zote','Kuchagua hadithi za Home carousel na Hero','Kuhakikisha lugha na viwango vya uandishi vinazingatiwa']],
     'en' => ['Editor-in-Chief', 'You decide the quality and direction of everything published.', ['Review and approve stories before publishing','Edit and correct content in every section','Choose the stories for the Home carousel and Hero','Make sure language and writing standards are followed']]],
   'S' => [
     'sw' => ['Mhariri wa Sehemu (Section editor)', 'Unasimamia sehemu uliyopewa pekee.', ['Kupokea na kuhariri hadithi za sehemu yako','Kupendekeza hadithi kwa Mhariri Mkuu','Kuweka sehemu yako ikiwa hai na ya kisasa','Kushauri waandishi (Contributors) wa sehemu yako']],
     'en' => ['Section editor', 'You look after your own section only.', ['Receive and edit stories in your section','Recommend stories to the Editor-in-Chief','Keep your section fresh and up to date','Guide the contributors in your section']]],
   'T' => [
     'sw' => ['Mfasiri (Translator)', 'Unafanya hadithi zifikie wasomaji wa Kiswahili na Kiingereza.', ['Kutafsiri hadithi kati ya Kiswahili na Kiingereza','Kuhakikisha maana na sauti ya mwandishi vinabaki','Kusahihisha tafsiri baada ya maoni ya wahariri']],
     'en' => ['Translator', 'You make stories reach both Swahili and English readers.', ['Translate stories between Swahili and English','Keep the writer\'s meaning and voice intact','Correct translations after editor feedback']]],
   'C' => [
     'sw' => ['Mchangiaji (Contributor)', 'Unaandika na kuwasilisha hadithi zako.', ['Kuandika hadithi na kuziwasilisha kwa ukaguzi','Kurekebisha hadithi kulingana na maoni ya wahariri','Kuhakikisha kazi ni halisi na si ya kunakili']],
     'en' => ['Contributor', 'You write and submit your own stories.', ['Write stories and submit them for review','Revise stories following editors\' feedback','Make sure your work is original and not copied']]],
  ];
  $d = ($D[$role] ?? $D['C'])[$en ? 'en' : 'sw'];
@endphp
<div class="mh" data-w="520px"><h3>{{ $en ? 'Duties' : 'Majukumu' }}</h3><button type="button" class="x" data-close aria-label="{{ $en ? 'Close' : 'Funga' }}">{!! \App\Nahau\Icons::svg('x','sm') !!}</button></div>
<div class="mb">
  <div class="pcard" style="text-align:left"><b>{{ $d[0] }}</b></div>
  <p style="margin:8px 0 12px;font-weight:600">{{ $d[1] }}</p>
  <ul style="margin:0;padding-left:20px;line-height:1.7">@foreach($d[2] as $x)<li>{{ $x }}</li>@endforeach</ul>
</div>
<div class="mf"><div class="sp"></div><button class="btn" type="button" data-close>{{ $en ? 'Close' : 'Funga' }}</button></div>
