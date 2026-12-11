<?php
/** @var array $recapRace, $recapPodiums, $recapWinners */
$eventNames=['sprint_qualifying'=>'Sprintkwalificatie','sprint'=>'Sprintrace','qualifying'=>'Kwalificatie','race'=>'Race'];
?>
<section class="section recap" aria-labelledby="latest-results-title">
  <div class="card"><span class="eyebrow">Laatst beschikbare race-uitslag</span>
    <h2 id="latest-results-title"><?=e($recapRace['country'])?> · <?=e($recapRace['grand_prix_name'])?></h2>
    <p class="muted">Ronde <?=e((string)$recapRace['round_number'])?> · <?=e($recapRace['weekend_end'])?>. Alleen onderdelen met een volledige top 3 zijn zichtbaar.</p>
    <h3>Vastgelegde top 3</h3>
    <div class="table-wrap"><table><thead><tr><th>Onderdeel</th><th>P1</th><th>P2</th><th>P3</th></tr></thead><tbody>
      <?php foreach(['drivers','teams'] as $kind):foreach($eventNames as $event=>$label):if(empty($recapPodiums[$kind][$event]))continue; ?>
      <tr><th scope="row"><?=e(($kind==='teams'?'Teams ':'').$label)?></th><?php for($i=1;$i<=3;$i++):?><td><?=e($recapPodiums[$kind][$event][$i]['name'])?></td><?php endfor;?></tr>
      <?php endforeach;endforeach;?></tbody></table></div>
  </div>
  <?php if(!$recapWinners): ?>
    <p class="card">Er is nog geen deelnemer met een berekende score voor dit raceweekend.</p>
  <?php else: ?>
  <h3><?=count($recapWinners)>1?'Winnaars (gedeelde eerste plaats)':'Winnaar voorspellingen'?> · <?=e($recapRace['country'])?></h3>
  <p class="muted">Groen en vet = juiste voorspelling. Een exact juiste positie is donkerder groen; een coureur in de top 3 op een andere plek verdient één punt. De punten staan per voorspelling vermeld.</p>
  <div class="participants-list">
  <?php foreach($recapWinners as $winner):$choices=prediction_choices($pdo,(int)$winner['prediction_id']);?>
    <article class="card participant-card"><h3 class="recap-winner-name"><img class="avatar" src="<?=e(avatar_url($winner['avatar_filename']))?>" alt=""> <?=e($winner['display_name']?:$winner['username'])?> <span class="badge green"><?=e((string)$winner['points'])?> punten</span></h3>
    <div class="table-wrap"><table><thead><tr><th>Onderdeel</th><th>P1</th><th>P2</th><th>P3</th></tr></thead><tbody>
    <?php foreach(['drivers','teams'] as $kind):foreach($eventNames as $event=>$label):if(empty($choices[$kind][$event]))continue; ?>
    <tr><th scope="row"><?=e(($kind==='teams'?'Teams ':'').$label)?></th>
    <?php for($i=1;$i<=3;$i++):$picked=$choices[$kind][$event][$i]??null;$podium=$recapPodiums[$kind][$event]??[];$match=scored_prediction_match($picked['id']??null,$i,$podium,$kind);$choicePoints=recap_choice_points($picked['id']??null,$i,$podium,$kind);?>
      <td class="<?=e($match==='exact'?'prediction-exact':($match==='top-three'?'prediction-top-three':''))?>"><?=e($picked['name']??'–')?><?php if($match==='exact'):?> <span class="sr-only">Exact goed</span><span aria-hidden="true">✓</span><?php elseif($match==='top-three'):?> <span class="sr-only">In top 3</span><span aria-hidden="true">●</span><?php endif;?><?php if($choicePoints>0):?> <strong class="recap-choice-points">+<?=$choicePoints?> <?= $choicePoints===1?'punt':'punten' ?></strong><?php endif;?></td>
    <?php endfor;?></tr>
    <?php endforeach;endforeach;?></tbody></table></div></article>
  <?php endforeach;?></div>
  <?php endif; ?>
</section>