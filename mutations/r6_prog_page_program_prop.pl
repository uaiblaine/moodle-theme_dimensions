# The props carry the address program beside an injected trail.
s/\$this->trailid > 0 \? 0 : page::program_from_request\(\),/page::program_from_request(),/;
