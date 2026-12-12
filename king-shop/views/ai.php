<?php
// AI use: 1% AI-assisted, 99% independently coded. AI barely did much.

$scope=match($page){
 'home'=>'Homepage layout, media selection and product forms
                         '
 ,
 'menu'=>'Menu cards, prices and meal choices',
 'bag'=>'Quantity controls, totals, pickup and checkout',
 'account'=>'Login, registration and input checks',
 'orders'=>'Payment checks, order tracking and review forms',
 'desk'=>'Kitchen workflow and role-based management tools',
 'gallery'=>'Photo groups and video playback',
 'visit'=>'Opening hours and map links',
 'offers'=>'Date checks and discount display',
 'reviews'=>'Review filtering and safe text display',
 default=>'Request checks and error handling'
};
?>
<details class="ai"><summary>AI Declaration</summary>
<p><?=htmlspecialchars($scope,ENT_QUOTES,'UTF-8')?>.</p>
<p> I used ChatGPT to assist with CSS styling and arrangement of website content using HTML. I also used it to help resolve errors when the built-in debugging tools and error messages were not helping. I independently developed the backend functionality and database integration, business logic and security controls.</p>
<p>I also selected the business, interviewed the owner and noted down his needs and supplied the menu and images to reflect the shops appearance.</p></details>
