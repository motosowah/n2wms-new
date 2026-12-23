# print("Hello world!")

# create rack function #
def create_rack():
    print('Rack')
    # define rack #
    for i in range(ord('A'), ord('Z') + 1):
        rack = chr(i)
        # print(chr(i))
        # define bay/column #
        for bay in range(1, 25):
            # define level #
            for lvl in range (1, 5):
                location = f"3{rack}-{bay}-{lvl}"
                print(location)


# create rack function with zero padding #
def create_rack_padded():
    print('Rack')
    # define rack #
    for i in range(ord('A'), ord('Z') + 1):
        rack = chr(i)
        # print(chr(i))
        # define bay/column #
        for bay in range(1, 25):
            bay_padded = f"{bay:02d}"
            # define level #
            for lvl in range (1, 4):
                location = f"3{rack}-{bay_padded}-{lvl}"
                print(location)


create_rack()
# create_rack_padded()