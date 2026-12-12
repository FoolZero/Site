<?php
/** @var array $recapRace, $recapPodiums, $recapRankings */
$eventNames=['sprint_qualifying'=>'Sprintkwalificatie','sprint'=>'Sprintrace','qualifying'=>'Kwalificatie','race'=>'Race'];
$scored=array_values(array_filter($recapRankings,static fn(array $p):bool=>(int)$p['scored_events']>0));
$winningScore=$scored?max(array_map(static fn(array $p):int=>(int)$p['points'],$scored)):null;
$winnerCount=$winningScore===null?0:count(array_filter($scored,static fn(array $p):bool=>(int)$p['points']===$winningScore));
?>
<section class="section recap" aria-labelledby="latest-results-title">
  <div class="card"><span class="eyebrow">Laatst afgesloten race</span>
    <h2 id="latest-results-title"><?=e($recapRace['country'])?> · <?=e($recapRace['grand_prix_name'])?></h2>
    <p class="muted">Ronde <?=e((string)$recapRace['round_number'])?> · <?=e($recapRace['weekend_end'])?>. Alleen onderdelen met een volledige top 3 zijn zichtbaar. Nog niet verwerkte scores worden apart vermeld.</p>
    <h3>Vastgelegde top 3</h3>
    <?php if(!$recapPodiums['drivers'] && !$recapPodiums['teams']):?><p class="muted">Nog geen volledige uitslagen beschikbaar.</p><?php else:?>
    <div class="table-wrap"><table class="prediction-matrix"><colgroup><col><col><col><col></colgroup><thead><tr><th>Onderdeel</th><th>P1</th><th>P2</th><th>P3</th></tr></thead><tbody>
      <?php foreach($eventNames as $event=>$label): foreach(['drivers','teams'] as $kind):if(empty($recapPodiums[$kind][$event]))continue; ?>
      <tr><th scope="row"><?=e(($kind==='teams'?'Teams ':'').$label)?></th><?php for($i=1;$i<=3;$i++):?><td><?=e($recapPodiums[$kind][$event][$i]['name'])?></td><?php endfor;?></tr>
      <?php endforeach;endforeach;?></tbody></table></div><?php endif;?>
  </div>
  <h3>Punten van alle voorspellingen · <?=e($recapRace['country'])?></h3>
  <p class="muted">Groen en vet = juiste voorspelling; een coureur in de top 3 op een andere plaats verdient 1 punt. De punten staan achter elke goede keuze. De totaalpunten per deelnemer zijn gebaseerd op de berekende scores.</p>
  <?php if(!$recapRankings): ?>
    <p class="card">Er zijn geen voorspellingen voor dit raceweekend.</p>
  <?php else: ?>
  <div class="participants-list">
  <?php $recapPlace=0;foreach($recapRankings as $participant):$recapPlace++;
    $choices=prediction_choices($pdo,(int)$participant['prediction_id']);
    $hasScore=(int)$participant['scored_events']>0;
    $isWinner=$hasScore && $winningScore!==null && (int)$participant['points']===$winningScore;
  ?>
    <article class="card participant-card <?=$isWinner?'recap-winner':''?> <?=$recapPlace<=3?'podium-card':''?>">
      <h3 class="recap-winner-name"><?=ranking_position($recapPlace)?><img class="avatar" src="<?=e(avatar_url($participant['avatar_filename']))?>" alt=""> <?=e($participant['display_name']?:$participant['username'])?>
      <?php if($hasScore):?><span class="badge <?=$isWinner?'green':''?>"><?=e((string)$participant['points'])?> punten</span><?php else:?><span class="badge">Punten nog niet berekend</span><?php endif;?>
      <?php if($isWinner):?><span class="badge amber"><?=$winnerCount>1?'Gedeelde winnaar':'Winnaar'?></span><?php endif;?></h3>
      <div class="table-wrap"><table class="prediction-matrix"><colgroup><col><col><col><col></colgroup><thead><tr><th>Onderdeel</th><th>P1</th><th>P2</th><th>P3</th></tr></thead><tbody>
      <?php foreach($eventNames as $event=>$label):foreach(['drivers','teams'] as $kind):if(empty($choices[$kind][$event]))continue; ?>
      <tr><th scope="row"><?=e(($kind==='teams'?'Teams ':'').$label)?></th>
      <?php for($i=1;$i<=3;$i++):$picked=$choices[$kind][$event][$i]??null;$podium=$recapPodiums[$kind][$event]??[];$match=scored_prediction_match($picked['id']??null,$i,$podium,$kind);$choicePoints=recap_choice_points($picked['id']??null,$i,$podium,$kind);?>
        <td class="<?=e($match==='exact'?'prediction-exact':($match==='top-three'?'prediction-top-three':''))?>"><?=e($picked['name']??'–')?><?php if($match==='exact'):?> <span class="sr-only">Exact goed</span><span aria-hidden="true">✓</span><?php elseif($match==='top-three'):?> <span class="sr-only">In top 3</span><span aria-hidden="true">●</span><?php endif;?><?php if($choicePoints>0):?> <strong class="recap-choice-points">+<?=$choicePoints?> <?= $choicePoints===1?'punt':'punten' ?></strong><?php endif;?></td>
      <?php endfor;?></tr>
      <?php endforeach;endforeach;?></tbody></table></div>
    </article>
  <?php endforeach;?></div>
  <?php endif; ?>
</section>
