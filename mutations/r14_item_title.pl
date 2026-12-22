# Import an item without its title.
s/smartmenu_item::TYPEDIVIDER && \$lacks\('title'\)/smartmenu_item::TYPEDIVIDER \&\& false/;
