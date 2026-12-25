<?php
if (empty($admin)) exit;
$row = ['name'=>'','position'=>($categoryRows ? end($categoryRows)['position']+1 : 1)];
if ($id) {
    $query=$db->prepare('SELECT * FROM categories WHERE id=?');
    $query->execute([$id]);
    $row=$query->fetch(PDO::FETCH_ASSOC) ?: redirectAdmin('Category not found.');
}
if ($post && $action==='delete' && $id) {
    $delete=$db->prepare('DELETE FROM categories WHERE id=? AND NOT EXISTS
        (SELECT 1 FROM channels WHERE category=categories.name)');
    $delete->execute([$id]);
    if ($delete->rowCount()) redirectAdmin('Category deleted.');
    $error='Move all channels to another category before deleting this one.';
}
if ($post && $action==='save') {
    $name=$row['name']=trim((string)($_POST['name'] ?? ''));
    $position=$row['position']=trim((string)($_POST['position'] ?? ''));
    if ($name==='' || strcasecmp($name,'All Channels')===0 || filter_var($position,FILTER_VALIDATE_INT)===false) {
        $error='Enter a category name and a whole number for the serial.';
    } else {
        try {
            if ($id) {
                $db->prepare('UPDATE categories SET name=?,position=? WHERE id=?')->execute([$name,$position,$id]);
            } else {
                $db->prepare('INSERT INTO categories(name,position) VALUES(?,?)')->execute([$name,$position]);
            }
            redirectAdmin('Category saved.');
        } catch (PDOException $e) {
            $error=$e->getCode()==='23000' ? 'Category name already exists.' : 'Unable to save category.';
        }
    }
}
