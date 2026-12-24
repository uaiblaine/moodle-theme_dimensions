# Say under a press that the rows could not be read.
s/await pressThrough\(\);(\s*if \(seq === rowsseq)/$1/;
