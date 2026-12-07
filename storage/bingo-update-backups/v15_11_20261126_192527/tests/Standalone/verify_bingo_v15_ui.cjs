'use strict';
const fs = require('node:fs');
const vm = require('node:vm');
const assert = require('node:assert/strict');
const path = require('node:path');
const root = path.resolve(__dirname, '../../public/assets');
const listeners = new Map();
const doc = {
  hidden: false,
  addEventListener: (name, fn) => listeners.set(name, fn),
  removeEventListener: name => listeners.delete(name),
};
const context = vm.createContext({window: {}, document: doc, Intl, Number, console});
vm.runInContext(fs.readFileSync(path.join(root, 'bingo-v15-audio-sync.js'), 'utf8'), context);
const calls = [];
const cancelled = [];
const audio = context.window.BingoV15AudioSync.createAudioSync({
  speak: ball => calls.push(ball),
  cancel: () => cancelled.push(true),
});
audio.push({roundId:1,sequence:1,ball:11});
audio.push({roundId:1,sequence:1,ball:11});
assert.deepEqual(calls,[11]);
doc.hidden=true; listeners.get('visibilitychange')();
audio.push({roundId:1,sequence:2,ball:22});
assert.deepEqual(calls,[11]);
doc.hidden=false; listeners.get('visibilitychange')();
audio.push({roundId:1,sequence:4,ball:44});
assert.deepEqual(calls,[11]);
audio.push({roundId:1,sequence:5,ball:55});
assert.deepEqual(calls,[11,55]);
audio.push({roundId:2,sequence:1,ball:6});
assert.deepEqual(calls,[11,55,6]);
audio.destroy();
vm.runInContext(fs.readFileSync(path.join(root, 'bingo-v15-pattern-display.js'),'utf8'),context);
const select=context.window.BingoV15PatternDisplay.chooseWinners;
const valid=Array.from(select(5,[
 {round_id:4,verified:true,paid:true,pattern:'corners',prize_cents:5000},
 {round_id:5,verified:true,paid:false,pattern:'corners',prize_cents:5000},
 {round_id:5,verified:true,paid:true,pattern:'corners',prize_cents:5000},
 {round_id:5,verified:true,paid:true,pattern:'blackout',prize_cents:0},
]));
assert.equal(valid.length,1); assert.equal(valid[0][0],'corners');
console.log('PASS: v15.2 JS — round-specific valid wins and visibility-aware audio queue');
