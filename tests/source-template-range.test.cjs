const assert=require('node:assert/strict');
const test=require('node:test');
const {selectEntries}=require('../scripts/capture-source-previews.cjs');
const catalog=Array.from({length:60},(_,i)=>({source_id:i+1}));

test('selects thirty new entries without including the first twenty',()=>{
  const entries=selectEntries(catalog,20,30);
  assert.equal(entries.length,30);
  assert.deepEqual(entries.map(e=>e.source_id),Array.from({length:30},(_,i)=>i+21));
});

test('default capture remains the first twenty and incomplete ranges are rejected',()=>{
  assert.equal(selectEntries(catalog).length,20);
  for(const [offset,count] of [[-1,30],[20,0],[20,51],[20.5,30],[50,30]])assert.throws(()=>selectEntries(catalog,offset,count));
});
