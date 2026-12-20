import {GLTFLoader} from 'three/addons/loaders/GLTFLoader.js';
import * as T from 'three';
import fs from 'node:fs';
import assert from 'node:assert/strict';
const {scene,animations}=await new GLTFLoader().parseAsync(new Uint8Array(fs.readFileSync(process.argv[2])).buffer,'');
const bones=new Set();
scene.traverse(o=>o.skeleton?.bones.forEach(b=>bones.add(b)));
console.log(bones.size,animations.map(a=>a.name));
const mixer=new T.AnimationMixer(scene);
mixer.clipAction(animations.find(a=>a.name==='Walking')||animations[0]).play();
function sample(dt){
 mixer.update(dt);
 scene.updateMatrixWorld(true);
 return [...bones].flatMap(b=>b.matrixWorld.toArray());
}
const a=sample(0),b=sample(.21);
assert(b.every(Number.isFinite));
assert.notDeepEqual(a,b);
mixer.timeScale=0;
assert.deepEqual(sample(.2),b);
console.log('OK');
