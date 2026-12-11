'use strict';
const fs = require('node:fs');
const vm = require('node:vm');
const assert = require('node:assert/strict');
const cards = [
  {dataset:{search:'Nederland Dutch Grand Prix Circuit Zandvoort',sprint:'0'},hidden:false},
  {dataset:{search:'België Belgian Grand Prix Circuit de Spa-Francorchamps',sprint:'1'},hidden:false},
  {dataset:{search:'Monaco Monaco Grand Prix Circuit de Monaco',sprint:'0'},hidden:false}
];
const search={value:'',handlers:{},addEventListener(n,handler){this.handlers[n]=handler;}};
const sprint={value:'all',handlers:{},addEventListener(n,handler){this.handlers[n]=handler;}};
const empty={hidden:true};
const grid={querySelectorAll:selector=>{assert.equal(selector,'.race-card');return cards;}};
const elements={raceSearch:search,sprintFilter:sprint,raceGrid:grid,raceSearchEmpty:empty};
vm.runInNewContext(fs.readFileSync('f1.baan8.nl/assets/calendar.js','utf8'),{document:{getElementById:id=>elements[id]}});
function expect(text,filter,visible){search.value=text;sprint.value=filter;search.handlers.input();assert.deepEqual(cards.map(c=>!c.hidden),visible);assert.equal(empty.hidden,visible.some(Boolean));}
expect('spa-francorchamps','all',[false,true,false]);
expect('BELGIE','all',[false,true,false]);
expect('Grand Prix Monaco','all',[false,false,true]);
expect('zandvoort','all',[true,false,false]);
expect('grand prix','sprint',[false,true,false]);
expect('zandvoort','sprint',[false,false,false]);
expect('','all',[true,true,true]);
console.log('PASS calendar live search: circuit, country, Grand Prix, accent folding, combined filter, empty state');
