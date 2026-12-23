<!DOCTYPE html>
<html>
<head>
    <title>Users List</title>
</head>
<body>

<h2>Users Table</h2>

<table>
    <thead>
        <tr>
            <th>id_user</th>
            <th>username</th>
            <th>password</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($data as $user): ?>
        <tr>
            <td><?= $user['id_user'] ?></td>
            <td><?= esc($user['username']) ?></td>
            <td><?= $user['password'] ?></td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>

</body>
</html>
