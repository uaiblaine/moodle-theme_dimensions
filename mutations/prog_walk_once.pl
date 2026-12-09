# A step is placed once, however often it is listed. Sets stay taken once, so the mutant still ends: with no guard
# at all a set listing itself recurses until memory runs out, which gives no verdict.
s/unset\(\$unused\[\$childid\]\);/if (\$child->type === 'set') {\n                unset(\$unused[\$childid]);\n            }/;
