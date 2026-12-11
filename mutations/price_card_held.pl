# A card reads every event as not yet held.
s/\$held = landingfields::is_held\(\(int\) \$this->values->model, \(int\) \$this->course->enddate, time\(\)\);/\$held = false;/;
