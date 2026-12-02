# Annotate the whole picture area, not each archived row's files: any picture field's file travels.
s/annotate_files\('customfield_picture', 'file', 'id'\)/annotate_files('customfield_picture', 'file', null)/;
