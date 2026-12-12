<h2>Staff management</h2>
<div class="split settings">
<article>
<h3>Invite kitchen staff</h3>
<p>Staff can manage orders, delivery calls and fee collection. Only owners can manage staff, prices and sales reports.</p>
<?php
// AI usage was at about 3%
form('invite_staff');
input('Staff email','email','','email','maxlength="254" autocomplete="off"');
?>
<button>Invite staff member</button></form>
<p>Each person sets their own password using a one-time link. Links expire after 30 minutes.</p>
<?php if(localDemo()):?><small>Demo mode · Find the link in the PHP server terminal. No email is sent.</small><?php endif?>
</article>
<section>
<h3>Kitchen accounts</h3>
<?php
$team=$s->all("SELECT u.id,u.email, u.hash='pending' AS pending, COALESCE(a.enabled,1) AS enabled
 FROM users u LEFT JOIN staff_access a ON a.user_id=u.id WHERE u.role='staff' ORDER BY u.email");
if(!$team)echo '<p>No kitchen accounts yet.</p>';
foreach($team as $member): ?>
<article>
<strong><?=e($member['email'])?></strong>
<p><?=$member['enabled']?($member['pending']?'Invitation pending':'Active'):'Deactivated'?></p>
<div class="staff-actions">
<?php if($member['enabled']):form('staff_link',$member['id']);?>
<button><?=$member['pending']?'Resend invitation':'Send password reset'?></button></form>
<?php form('disable_staff',$member['id']);?>
<button class="plain">Deactivate</button></form>
<?php else:form('enable_staff',$member['id']);?><button>Reactivate</button></form><?php endif?>
</div>
</article>
<?php endforeach?>
<p>Deactivating someone cancels their unused links and ends access on their next request. Their past orders remain on file.</p>
</section>
</div>
